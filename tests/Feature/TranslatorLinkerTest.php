<?php

namespace Tests\Feature;

use App\Bdfi\TitleMerger;
use App\Bdfi\Translators\NameLookalikes;
use App\Bdfi\Translators\TranslatorLinker;
use App\Enums\UserRole;
use App\Livewire\TranslatorLinkTool;
use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Traducteurs, étape 5 : rattachement des œuvres à leurs traducteurs d'après le champ texte */
class TranslatorLinkerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
    }

    private function author(string $name, string $firstName, ?string $nomBdfi = null): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'nom_bdfi' => $nomBdfi]);
    }

    private function title(?string $translators): Title
    {
        return Title::create([
            'name' => 'Texte ' . $translators, 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $translators,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
    }

    /** @return string[] « nom étape.rang » */
    private function links(Title $title): array
    {
        return $title->translatorAuthors()->get()
            ->map(fn ($a) => "{$a->name} {$a->pivot->stage}.{$a->pivot->order}")->all();
    }

    public function test_run_creates_non_authors_links_and_counts(): void
    {
        $durastanti = $this->author('Durastanti', 'Pierre-Paul', 'DURASTANTI Pierre-Paul');
        $title = $this->title('HILLING Simone & GOIMARD Jacques + DURASTANTI P.-P.');
        $couple = $this->title('CIMENT Jeannine et Michel');
        $unknown = $this->title('?');

        $done = TranslatorLinker::run();

        $this->assertSame(4, $done['created']);
        $this->assertSame(['Hilling 1.1', 'Goimard 1.2', 'Durastanti 2.1'], $this->links($title));
        $this->assertSame(['Jeannine', 'Michel'], $couple->translatorAuthors()->pluck('first_name')->all());
        $this->assertSame([], $this->links($unknown));

        $hilling = Author::firstWhere('nom_bdfi', 'HILLING Simone');
        $this->assertSame(['Hilling', 'Simone', false, 0, 1],
            [$hilling->name, $hilling->first_name, $hilling->is_author, $hilling->titles_count, $hilling->translations_count]);
        $this->assertSame('simone-hilling', $hilling->slug);
        $this->assertDatabaseHas('revisions', ['revisionable_type' => Author::class, 'revisionable_id' => $hilling->id, 'key' => 'created_at']);
        $this->get('/auteurs/' . $hilling->slug)->assertOk();
        $this->assertTrue($durastanti->fresh()->is_author);
        $this->assertSame(1, $durastanti->fresh()->translations_count);
        $this->assertSame('CIMENT Jeannine et Michel', $couple->fresh()->translators);
    }

    public function test_second_run_changes_nothing(): void
    {
        foreach (['IZABELLE P.J.', 'IZABELLE P.-J.', 'IZABELLE P. J.', 'RANVOISE Patricia', 'RANVOISé Patricia', 'CLARO', '? & ROTH Anne'] as $label) {
            $this->title($label);
        }
        $first = TranslatorLinker::run();
        $rows = DB::table('title_translator')->orderBy('id')->get()->toJson();

        $this->assertSame([4, 7], [$first['created'], $first['added']]);
        $this->assertSame(['created' => 0, 'added' => 0, 'removed' => 0, 'unresolved' => 0], TranslatorLinker::run());
        $this->assertSame($rows, DB::table('title_translator')->orderBy('id')->get()->toJson());
        $this->assertSame('Ranvoisé', Author::firstWhere('first_name', 'Patricia')->name);
    }

    public function test_author_keeps_priority_for_initials_after_creation(): void
    {
        $gallet = $this->author('Gallet', 'Georges H.', 'GALLET Georges H.');
        $title = $this->title('GALLET G.H.');
        $this->title('GALLET George H.');   // faute de frappe : une fiche de mêmes initiales sera créée

        $this->assertSame(1, TranslatorLinker::run()['created']);
        $this->assertSame([0, 0], [count(TranslatorLinker::plan()['add']), count(TranslatorLinker::plan()['remove'])]);
        $this->assertSame([$gallet->id], $title->translatorAuthors()->pluck('authors.id')->all());
    }

    public function test_changed_label_updates_links_without_creating_authors(): void
    {
        $pagel = $this->author('Pagel', 'Michel', 'PAGEL Michel');
        $collon = $this->author('Collon', 'Hélène', 'COLLON Hélène');
        $title = $this->title('PAGEL Michel');
        $this->assertSame(['Pagel 1.1'], $this->links($title));
        $count = Author::count();

        $title->update(['translators' => 'COLLON Hélène + INCONNU Jean']);

        $this->assertSame(['Collon 1.1'], $this->links($title));
        $this->assertSame([0, 1], [$pagel->fresh()->translations_count, $collon->fresh()->translations_count]);
        $this->assertSame($count, Author::count());   // INCONNU Jean : pas de fiche avant le passage de l'outil

        $title->update(['translators' => null]);
        $this->assertSame([], $this->links($title));
        $this->assertSame(0, $collon->fresh()->translations_count);
    }

    public function test_ambiguous_name_is_left_unresolved(): void
    {
        $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $title = $this->title('GARCIA Alexandre');

        $this->assertSame(['GARCIA Alexandre' => [$title->id]], TranslatorLinker::plan()['unresolved']);
        $this->assertSame([], $this->links($title));
    }

    public function test_merge_follows_the_kept_label(): void
    {
        $pagel = $this->author('Pagel', 'Michel', 'PAGEL Michel');
        $collon = $this->author('Collon', 'Hélène', 'COLLON Hélène');
        [$kept, $removed] = [$this->title('PAGEL Michel'), $this->title('COLLON Hélène')];

        TitleMerger::merge($kept, collect([$removed]), ['translators' => 'COLLON Hélène']);

        $this->assertSame(['Collon 1.1'], $this->links($kept));
        $this->assertSame([0, 1], [$pagel->fresh()->translations_count, $collon->fresh()->translations_count]);
    }

    public function test_names_of_new_authors(): void
    {
        foreach ([
            'LE BERRE Frédéric' => ['Le Berre', 'Frédéric'],
            "D'HOOGHE Marc" => ["D'Hooghe", 'Marc'],
            'McGREGOR Charline' => ['McGregor', 'Charline'],
            'MOUSNIER-LOMPRé Arnaud' => ['Mousnier-Lompré', 'Arnaud'],
            'PUGI Jean-pierre' => ['Pugi', 'Jean-Pierre'],
            'DECOURT MArtine' => ['Decourt', 'Martine'],
            "YVOIRE Carole d'" => ['Yvoire', "Carole d'"],
            'PREMONVILLE Marie de' => ['Premonville', 'Marie de'],
            'IZABELLE P.-J.' => ['Izabelle', 'P.-J.'],
            'STUDIO MAKMA' => ['Studio Makma', null],
        ] as $label => $expected) {
            $new = TranslatorLinker::attributes([$label => 1]);
            $this->assertSame([...$expected, $label], [$new['name'], $new['first_name'], $new['nom_bdfi']]);
        }
        $this->assertNull(TranslatorLinker::attributes([str_repeat('A', 33) . ' Jean' => 1]));
    }

    public function test_lookalikes(): void
    {
        $lahana = $this->author('Lahana', 'Jacqueline', 'LAHANA Jacqueline');
        foreach (['GOULET Gilles', 'GOULLET Gilles', 'DURAND Roger', 'ROGER Durand', 'LAHANA Jaqueline', 'MARTIN Sophie'] as $label) {
            $this->title($label);
        }

        $pairs = collect(NameLookalikes::find(TranslatorLinker::plan()['create']));

        $this->assertSame(['DURAND Roger', 'GOULET Gilles', 'LAHANA Jaqueline'], $pairs->pluck('name')->all());
        $this->assertSame($lahana->id, $pairs->last()['author_id']);
    }

    public function test_tool_simulates_then_links(): void
    {
        $title = $this->title('HILLING Simone');
        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create());
        $this->get('/admin/outils/rattacher-traducteurs')->assertOk()->assertSee('Simuler');

        $tool = Livewire::test(TranslatorLinkTool::class)->call('simulate')->assertSee('HILLING Simone');
        $this->assertSame([], $this->links($title));

        $tool->call('run')->assertSee('1 fiche(s) créée(s), 1 liaison(s) ajoutée(s)')->assertSee('Rien à faire');
        $this->assertSame(['Hilling 1.1'], $this->links($title));
    }

    public function test_tool_is_for_admins_only(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/outils/rattacher-traducteurs')->assertForbidden();
    }
}
