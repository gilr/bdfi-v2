<?php

namespace Tests\Feature;

use App\Bdfi\Export\BookComparator;
use App\Bdfi\Export\BookExporter;
use App\Bdfi\Import\BookAnalyzer;
use App\Bdfi\Import\BookImporter;
use App\Bdfi\Import\BookLookup;
use App\Bdfi\Import\ImportOptions;
use App\Bdfi\Import\WebInteractor;
use App\Models\Author;
use App\Models\Collection;
use App\Models\Country;
use App\Models\Publication;
use App\Models\Publisher;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Livewire\BookImport;
use App\Livewire\BookImportAnalysis;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Traducteurs, étape 11 : import (œuvre retrouvée, noms signalés) et export */
class TranslatorImportExportTest extends TestCase
{
    use RefreshDatabase;

    private Author $king;
    private Author $hilling;
    private Author $goimard;
    private Author $durastanti;
    private Publisher $publisher;

    protected function setUp(): void
    {
        parent::setUp();
        Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        $this->king = $this->author('King', 'Stephen');
        $this->hilling = $this->author('Hilling', 'Simone');
        $this->goimard = $this->author('Goimard', 'Jacques');
        $this->durastanti = $this->author('Durastanti', 'Pierre-Paul');
        $this->publisher = Publisher::create(['name' => 'Denoël', 'year_start' => 1930, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
    }

    private function author(string $name, string $firstName): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'nom_bdfi' => mb_strtoupper($name) . " $firstName",
            'is_visible' => true, 'is_pseudonym' => false, 'quality' => 'vide']);
    }

    private function title(string $translators): Title
    {
        $title = Title::create(['name' => 'Cujo', 'type' => 'novel', 'variant_type' => 'premier', 'title_vo' => 'Cujo', 'translators' => $translators,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        $title->authors()->attach($this->king->id);

        return $title;
    }

    private function book(string $translators, string $isbn = '2-226-01487-X'): array
    {
        $authors = [['auteur_prenom' => 'Stephen', 'auteur_nom' => 'King', 'auteur_role' => 'author']];

        return [
            'editeur' => 'Denoël', 'collection' => '', 'auteurs' => $authors, 'titre' => 'Cujo', 'isbn' => $isbn, 'status' => 'paru',
            'approximate_parution' => '1982-05-00', 'support' => 'papier', 'format' => 'gf', 'type_ouvrage' => 'roman', 'est_genre' => 'oui',
            'sommaire' => [['titre' => 'Cujo', 'auteurs' => $authors, 'titre_vo' => 'Cujo', 'copyright' => '1981', 'type_texte' => 'novel',
                'traducteurs' => $translators, 'est_genre' => 'oui']],
        ];
    }

    private function import(array ...$books): array
    {
        return (new BookImporter(new ImportOptions(dryRun: false, stepByStep: false, bookByBook: false), new WebInteractor()))->run($books);
    }

    private function find(string $translators): ?int
    {
        return (new BookLookup())->title('Cujo', [$this->king->id], 'Cujo', $translators, 'novel')?->id;
    }

    public function test_existing_title_is_found_however_translators_are_written(): void
    {
        $title = $this->title('HILLING Simone & GOIMARD Jacques + DURASTANTI Pierre-Paul');

        foreach (['HILLING Simone & GOIMARD Jacques + DURASTANTI Pierre-Paul', 'GOIMARD Jacques, HILLING Simone + DURASTANTI P.-P.',
            'Hilling Simone et Goimard Jacques + DURASTANTI Pierre Paul'] as $same) {
            $this->assertSame($title->id, $this->find($same), $same);
        }
        foreach (['', '?', 'HILLING Simone', 'HILLING Simone & GOIMARD Jacques', 'DURASTANTI Pierre-Paul + HILLING Simone & GOIMARD Jacques',
            'HILLING Simone & GOIMARD Jacques & DURASTANTI Pierre-Paul'] as $other) {
            $this->assertNull($this->find($other), $other);
        }
    }

    public function test_unknown_translator_and_no_translator_are_different_titles(): void
    {
        $none = $this->title('');
        $unknown = $this->title('?');

        $this->assertSame([$none->id, $unknown->id], [$this->find(''), $this->find('?')]);
    }

    public function test_identical_label_wins_among_equivalent_titles(): void
    {
        $this->title('HILLING Simone et GOIMARD Jacques');
        $exact = $this->title('HILLING Simone & GOIMARD Jacques');

        $this->assertSame($exact->id, $this->find('HILLING Simone & GOIMARD Jacques'));
    }

    public function test_title_id_of_the_file_is_kept_when_only_the_spelling_changed(): void
    {
        $title = $this->title('HILLING Simone & GOIMARD Jacques');
        $lookup = new BookLookup();
        $text = ['title_id' => $title->id] + $this->book('HILLING Simone, GOIMARD Jacques')['sommaire'][0];

        $this->assertSame($title->id, $lookup->findTitle($text, [$this->king->id])?->id);
        $this->assertSame([], $lookup->idMismatches());
    }

    public function test_import_reuses_the_title_and_links_known_translators(): void
    {
        $title = $this->title('HILLING Simone & GOIMARD Jacques');
        $stats = $this->import($this->book('GOIMARD Jacques, HILLING Simone'), $this->book('DURASTANTI Pierre-Paul', '2-226-02156-6'));

        $this->assertSame([2, []], [$stats['imported'], $stats['unlinked_translators']]);
        $new = Title::where('id', '<>', $title->id)->sole();   // une autre traduction : un seul nouveau titre
        $this->assertSame([$this->durastanti->id], $new->translatorAuthors->pluck('id')->all());
        $this->assertSame(1, $this->durastanti->fresh()->translations_count);
    }

    public function test_unknown_names_are_reported_before_and_after_import_without_creating_them(): void
    {
        $books = [$this->book('HILING Simone & DURASTANTI P.-P. & ?')];
        $authors = Author::count();

        $report = (new BookAnalyzer(new BookLookup()))->analyse($books);
        $this->assertSame([
            'HILING Simone' => 'aucune fiche',
            'DURASTANTI P.-P.' => "sera rattaché à la fiche n° {$this->durastanti->id} (prénom en initiales)",
        ], array_column($report->translatorIssues, 'issue', 'name'));
        $this->assertSame(2, $report->toArray()['translatorIssues']['count']);

        $stats = $this->import(...$books);
        $this->assertSame(['HILING Simone' => ['Cujo']], $stats['unlinked_translators']);
        $this->assertSame($authors, Author::count());
    }

    public function test_export_uses_the_linked_people_and_can_be_imported_again(): void
    {
        $this->import($this->book('HILLING Simone, DURASTANTI P.-P. + ? & INCONNU Jean'));
        $exporter = new BookExporter();
        $exported = $exporter->export([['type' => 'publisher', 'model' => $this->publisher, 'sigle' => '']]);

        $this->assertSame('HILLING Simone & DURASTANTI Pierre-Paul + ? & INCONNU Jean', $exported[0]['sommaire'][0]['traducteurs']);

        $fields = fn (string $label) => array_column((new BookComparator())->compare([$this->book($label)], $exported)['differences'], 'field');
        $this->assertNotContains('sommaire[1].traducteurs', $fields('DURASTANTI P.-P. et HILLING Simone + INCONNU Jean, ?'));
        $this->assertContains('sommaire[1].traducteurs', $fields('HILLING Simone'));

        DB::table('publications')->update(['isbn' => '?', 'name' => 'Autre']);   // le livre n'est plus reconnu, l'œuvre si
        $this->import(...$exported);
        $this->assertSame(1, Title::count());
    }

    public function test_illustrators_are_stored_with_the_copyright_sign(): void
    {
        $book = ['illustrateur_couv' => '(c)Mark Owen / (C) Arcangel Images', 'illustrateurs' => 'Manchu et (c)Corbis'] + $this->book('');
        $this->import($book, $this->book('', '2-226-02156-6'));

        [$with, $without] = Publication::orderBy('id')->get()->all();
        $this->assertSame(['© Mark Owen / © Arcangel Images', 'Manchu et © Corbis'], [$with->cover, $with->illustrators]);
        $this->assertNull($without->cover);

        // Le fichier d'origine ne diffère pas de la base
        $exported = ['illustrateur_couv' => $with->cover, 'illustrateurs' => $with->illustrators] + $this->book('');
        $this->assertSame([], (new BookComparator())->compare([$book], [$exported])['differences']);
    }

    public function test_new_title_takes_the_date_of_the_publication(): void
    {
        $this->import($this->book('HILLING Simone'));
        $this->assertSame('1982-05-00', Title::sole()->copyright_fr);
    }

    public function test_new_title_ignores_a_malformed_publication_date(): void
    {
        $this->import(['approximate_parution' => 'inconnue'] + $this->book('HILLING Simone'));
        $this->assertNull(Title::sole()->copyright_fr);
    }

    public function test_existing_title_copyright_fr_is_brought_back_to_an_earlier_import_date(): void
    {
        $title = $this->title('HILLING Simone & GOIMARD Jacques');
        $title->copyright_fr = '1990-00-00';
        $title->save();

        $stats = $this->import($this->book('GOIMARD Jacques, HILLING Simone'));

        $this->assertSame(["« Cujo » #{$title->id} : 1990-00-00 → 1982-05-00"], $stats['copyright_fr_updated']);
        $this->assertSame('1982-05-00', $title->fresh()->copyright_fr);
    }

    public function test_existing_title_copyright_fr_is_not_changed_when_not_later_than_the_import(): void
    {
        $title = $this->title('HILLING Simone & GOIMARD Jacques');
        $title->copyright_fr = '1980-00-00';
        $title->save();

        $stats = $this->import($this->book('GOIMARD Jacques, HILLING Simone'));

        $this->assertSame([], $stats['copyright_fr_updated']);
        $this->assertSame('1980-00-00', $title->fresh()->copyright_fr);
    }

    public function test_import_attaches_the_publication_to_the_ancestor_collections_too(): void
    {
        $collection = fn (string $name, ?int $parentId = null) => Collection::create(['name' => $name, 'shortname' => $name,
            'year_start' => 1990, 'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide',
            'is_in_v2beta' => false, 'parent_id' => $parentId, 'publisher_id' => $this->publisher->id]);
        $wiz = $collection('Wiz');
        $sub = $collection('Editions Collector', $wiz->id);

        $book = $this->book('HILLING Simone & GOIMARD Jacques');
        $book['collection'] = 'Editions Collector';

        $stats = $this->import($book);

        $publication = Publication::sole();
        $this->assertSame([$sub->id, $wiz->id], $publication->collections()->pluck('collections.id')->all());
        $this->assertSame(
            ["#{$publication->id} (Cujo) → Wiz (sous-collection : Editions Collector)"],
            $stats['attached_to_ancestor_collections']
        );
    }

    public function test_analysis_and_import_screens_show_the_names(): void
    {
        $this->actingAs(\App\Models\User::factory()->role(\App\Enums\UserRole::SYSADMIN)->create());
        $books = [$this->book('HILING Simone')];
        $report = (new BookAnalyzer(new BookLookup()))->analyse($books)->toArray();

        Livewire::test(BookImportAnalysis::class)->set('result', ['file' => 'x.json', 'books' => 1, 'toAdd' => null, 'report' => $report])
            ->assertSee('Traducteurs à vérifier (1)')->assertSee('HILING Simone : aucune fiche');

        $result = ['dryRun' => false, 'books' => 1, 'stats' => $this->import(...$books), 'log' => [], 'collection' => null];
        Livewire::test(BookImport::class)->set('mode', 'real')->set('result', $result)
            ->assertSee('HILING Simone : Cujo')->assertSee('/admin/rapports/traducteurs-controle', false);
    }
}
