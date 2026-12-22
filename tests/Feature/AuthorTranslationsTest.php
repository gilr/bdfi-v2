<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Country;
use App\Models\Publication;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Traducteurs, étape 7 : traductions et révisions sur la page auteur */
class AuthorTranslationsTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();
        $this->country = Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
    }

    private function author(string $name, string $firstName): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'nom_bdfi' => mb_strtoupper($name) . " $firstName",
            'country_id' => $this->country->id, 'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide']);
    }

    private function title(string $name, ?string $translators, string $type = 'novel', ?Author $by = null): Title
    {
        $title = Title::create([
            'name' => $name, 'type' => $type, 'variant_type' => 'premier', 'translators' => $translators, 'copyright' => '1974',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu', 'is_novelization' => 'non',
        ]);
        if ($by) {
            $title->authors()->attach($by);
        }

        return $title;
    }

    /** Texte de la page, sans balises ni espaces en trop */
    private function text(Author $author): string
    {
        $html = $this->get('/auteurs/' . $author->slug)->assertOk()->getContent();

        return preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('/<style>.*?<\/style>/su', '', $html)), ENT_QUOTES));
    }

    public function test_translator_only_has_just_the_translations_section(): void
    {
        $brackett = $this->author('Brackett', 'Leigh');
        $rosenthal = $this->author('Rosenthal', 'Mary');
        $this->title("L'Étoile rousse", 'ROSENTHAL Mary', by: $brackett);

        $text = $this->text($rosenthal);
        $this->assertStringContainsString("Traductions : Romans et courts romans : L'Étoile rousse (1974) - Leigh Brackett", $text);
        $this->assertStringNotContainsString('Afficher les publications', $text);
        $this->assertStringNotContainsString('révision', $text);

        // Sans traduction, la page de l'auteur ne change pas
        $text = $this->text($brackett);
        $this->assertStringContainsString('Afficher les publications', $text);
        $this->assertStringNotContainsString('Traductions', $text);
    }

    public function test_revisions_and_collaborations_are_told(): void
    {
        $durastanti = $this->author('Durastanti', 'Pierre-Paul');
        $this->author('Rosenthal', 'Mary');
        $this->author('Girard', 'Olivier');
        $this->title('Premier', 'ROSENTHAL Mary + DURASTANTI Pierre-Paul & GIRARD Olivier');
        $this->title('Second', '? + DURASTANTI Pierre-Paul', 'shortstory');
        $this->title('Troisième', 'DURASTANTI Pierre-Paul + GIRARD Olivier', 'fix-up-element');
        $this->author('Audiberti', 'Amélie');
        $this->title('Rhiannon', 'AUDIBERTI Amélie + DURASTANTI Pierre-Paul');
        $this->title('Supprimé', 'DURASTANTI Pierre-Paul')->delete();

        $text = $this->text($durastanti);
        $this->assertStringContainsString('Premier (1974) - révision de la traduction de Mary Rosenthal - avec Olivier Girard', $text);
        $this->assertStringContainsString("Fictions courtes : Second (1974) - révision d'une traduction non créditée", $text);
        $this->assertStringContainsString("révision de la traduction d'Amélie Audiberti", $text);
        $this->assertStringContainsString('Autres : Troisième (1974)', $text);
        $this->assertStringNotContainsString('Supprimé', $text);
    }

    public function test_translations_under_a_signature_show_on_the_main_page(): void
    {
        $demuth = $this->author('Demuth', 'Michel');
        $ferrer = $this->author('Ferrer', 'Jean-Michel');
        $demuth->signatures()->attach($ferrer);
        $this->title('Un texte', 'FERRER Jean-Michel');

        $this->assertStringContainsString('Un texte (1974) - sous le nom Jean-Michel Ferrer', $this->text($demuth));
        $this->assertStringNotContainsString('sous le nom', $this->text($ferrer));
    }

    public function test_translations_count_towards_the_tabs_threshold(): void
    {
        $collon = $this->author('Collon', 'Hélène');
        for ($i = 1; $i <= 24; $i++) {
            $this->title("Texte $i", 'COLLON Hélène');
        }
        $this->get('/auteurs/' . $collon->slug)->assertDontSee('id="tab4"', false);

        // 25 traductions : onglets, celui des traductions ouvert puisqu'il n'y a pas de bibliographie
        $this->title('Texte 25', 'COLLON Hélène');
        $this->get('/auteurs/' . $collon->slug)->assertOk()
            ->assertSee('Traductions (25)')
            ->assertSeeInOrder(['checked', 'id="tab4"'], false)
            ->assertDontSee('id="tab1"', false)
            ->assertDontSee('id="tab2"', false);

        // Avec une œuvre : la bibliographie s'ouvre d'abord
        $this->title('Son roman', null, by: $collon);
        $collon->publications()->attach(Publication::create([
            'status' => 'paru', 'name' => 'Son livre', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]), ['role' => 'author']);
        $this->get('/auteurs/' . $collon->slug)->assertSee('checked="checked" id="tab1"', false)
            ->assertSeeInOrder(['for="tab1">Bibliographie', 'for="tab2">Galerie', 'for="tab4">Traductions (25)'], false);
    }

    public function test_number_of_queries_does_not_grow_with_translations(): void
    {
        $collon = $this->author('Collon', 'Hélène');
        $count = function () use ($collon) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/auteurs/' . $collon->slug)->assertOk();

            return count(DB::getQueryLog());
        };
        $this->title('Texte 1', 'COLLON Hélène');
        $one = $count();
        for ($i = 2; $i <= 10; $i++) {
            $this->title("Texte $i", 'COLLON Hélène');
        }
        $this->assertSame($one, $count());
    }
}
