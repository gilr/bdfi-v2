<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Fiche auteur sans onglets : un titre façon onglet pour chaque bloc non vide */
class AuthorFlatBlocksTest extends TestCase
{
    use RefreshDatabase;

    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();
        $country = Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        $this->author = Author::create(['name' => 'Collon', 'first_name' => 'Hélène', 'nom_bdfi' => 'COLLON Hélène',
            'country_id' => $country->id, 'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'F', 'quality' => 'vide']);
    }

    private function title(string $name, ?string $translators = null): Title
    {
        return Title::create(['name' => $name, 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $translators,
            'copyright' => '1974', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu', 'is_novelization' => 'non']);
    }

    private function document(): void
    {
        DB::table('documents')->insert(['name' => 'Entretien', 'file' => 'docs/entretien.pdf', 'author_id' => $this->author->id,
            'item_type' => 'App\Models\Title', 'item_id' => 0]);
    }

    /** @return string[] */
    private function blocks(): array
    {
        $html = $this->get('/auteurs/' . $this->author->slug)->assertOk()->getContent();
        preg_match_all("/<h2 class='titre-bloc[^>]*><span>(.*?)<\/span>/", $html, $m);
        $this->assertSame($m[1] ? 1 : 0, substr_count($html, '.titre-bloc::before {'), 'Style présent une seule fois');

        return $m[1];
    }

    public function test_only_filled_blocks_have_a_title(): void
    {
        $this->title('Son roman')->authors()->attach($this->author);
        $this->assertSame(['Bibliographie'], $this->blocks());

        $this->title('Traduit', 'COLLON Hélène');
        $this->document();
        $this->assertSame(['Bibliographie', 'Traductions', 'Documents'], $this->blocks());
        $this->get('/auteurs/' . $this->author->slug)->assertSee('docs/entretien.pdf', false);
    }

    public function test_translator_with_a_document_has_no_empty_bibliography(): void
    {
        $this->title('Traduit', 'COLLON Hélène');
        $this->document();
        $this->assertSame(['Traductions', 'Documents'], $this->blocks());
    }

    public function test_documents_stay_under_the_bibliography_tab(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->title("Roman $i")->authors()->attach($this->author);
        }
        $this->document();
        $this->assertSame([], $this->blocks());
        $this->get('/auteurs/' . $this->author->slug)->assertSee('id="tab1"', false)->assertSee('docs/entretien.pdf', false);
    }
}
