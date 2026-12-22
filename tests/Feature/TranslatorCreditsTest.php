<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Country;
use App\Models\Publication;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Traducteurs, étape 6 : affichage sur les fiches œuvre et publication, avec liens vers leurs fiches */
class TranslatorCreditsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
    }

    private function author(string $name, string $firstName, bool $visible = true): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'nom_bdfi' => mb_strtoupper($name) . " $firstName", 'is_visible' => $visible]);
    }

    private function title(?string $translators): Title
    {
        return Title::create([
            'name' => 'Un texte', 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $translators,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu', 'is_novelization' => 'non',
        ]);
    }

    /** Ligne « Traduction : ... » de la page, sans balises ; null si absente */
    private function line(string $url): ?string
    {
        $html = $this->get($url)->assertOk()->getContent();
        if (! preg_match('/Traduction : .*?<\/div>/su', $html, $m)) {
            return null;
        }

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[0]), ENT_QUOTES)));
    }

    public function test_translators_are_linked_and_revisions_told_apart(): void
    {
        $this->author('Hilling', 'Simone');
        $this->author('Goimard', 'Jacques');
        $this->author('Collon', 'Hélène');
        $this->author('Durastanti', 'Pierre-Paul');
        $this->author('Girard', 'Olivier');
        $title = $this->title('HILLING Simone, GOIMARD Jacques & COLLON Hélène + DURASTANTI P.-P. + GIRARD Olivier');

        $url = '/oeuvres/' . $title->slug;
        $this->assertSame(
            'Traduction : Simone Hilling, Jacques Goimard et Hélène Collon, révisée par Pierre-Paul Durastanti, puis par Olivier Girard',
            $this->line($url)
        );
        $response = $this->get($url);
        $this->assertCount(5, $title->translatorAuthors);
        foreach ($title->translatorAuthors as $author) {
            $response->assertSee("href='/auteurs/{$author->slug}'", false);
        }
    }

    public function test_unknown_unlinked_or_hidden_translators_have_no_link(): void
    {
        $evrard = $this->author('Evrard', 'Lionel', visible: false);
        $title = $this->title("? & LÉCLUSE Émile d' + EVRARD Lionel");

        $url = '/oeuvres/' . $title->slug;
        $this->assertSame("Traduction : ? et Émile d' Lécluse, révisée par Lionel Evrard", $this->line($url));
        $this->get($url)->assertDontSee('/auteurs/' . $evrard->slug, false);
    }

    public function test_unknown_or_missing_translator(): void
    {
        $unknown = $this->title('?');
        $none = $this->title(null);

        $this->assertSame('Traduction : ?', $this->line('/oeuvres/' . $unknown->slug));
        $this->assertNull($this->line('/oeuvres/' . $none->slug));

        // Les membres voient la ligne même vide
        $this->actingAs(User::factory()->role(UserRole::GUEST)->create());
        $this->assertSame('Traduction :', $this->line('/oeuvres/' . $none->slug));
    }

    public function test_publication_shows_the_translators_of_its_main_title(): void
    {
        $collon = $this->author('Collon', 'Hélène');
        foreach (['COLLON Hélène' => 'Traduction : Hélène Collon', '?' => null] as $label => $expected) {
            $publication = Publication::create([
                'status' => 'paru', 'name' => 'Livre', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
                'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
                'isbn' => '?', 'is_verified' => false,
            ]);
            $publication->titles()->attach($this->title($label), ['level' => 0, 'order' => 1]);

            $this->assertSame($expected, $this->line('/publications/' . $publication->slug));
            if ($expected) {
                $this->get('/publications/' . $publication->slug)->assertSee("href='/auteurs/{$collon->slug}'", false);
            }
        }
    }
}
