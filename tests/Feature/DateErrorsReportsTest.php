<?php

namespace Tests\Feature;

use App\Bdfi\Reports\CriticalReports;
use App\Bdfi\Reports\PublicationTextDateErrors;
use App\Bdfi\Reports\TitleDateErrors;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\TableOfContent;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapports critiques de dates : texte fr avant l'original, publication avant un de ses textes */
class DateErrorsReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CriticalReports::forget();
    }

    private function title(string $name, ?string $copyright, ?string $fr): Title
    {
        return Title::create([
            'name' => $name, 'type' => 'novel', 'variant_type' => 'premier', 'copyright' => $copyright, 'copyright_fr' => $fr,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
    }

    private function publication(string $name, string $date, string $status = 'paru'): Publication
    {
        return Publication::create([
            'status' => $status, 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => $date, 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    private function link(Publication $p, Title $t): void
    {
        TableOfContent::create(['publication_id' => $p->id, 'title_id' => $t->id, 'level' => 0, 'order' => 1]);
    }

    public function test_title_with_french_date_before_original_is_found_only_when_certain(): void
    {
        $this->title('Erreur', '1980-05-00', '1975-00-00');
        $this->title('Correct', '1975-00-00', '1980-05-00');
        $this->title('Meme annee', '1980-00-00', '1980-03-00');      // incertain : même année
        $this->title('Meme mois', '1980-05-00', '1980-05-00');
        $this->title('Trimestre', '1980-T3-00', '1980-05-12');       // fr en mai, original T3 (juillet-septembre) : certain
        $this->title('Trimestre ok', '1980-T2-00', '1980-05-12');    // même trimestre : incertain
        $this->title('Inconnue', '0000-00-00', '1975-00-00');
        $this->title('Circa', '1980-circa', '1970-00-00');           // non comparé
        $this->title('Avant notre ere', '-400-circa', '1970-00-00'); // non comparé
        $this->title('Sans date fr', '1980-00-00', null);
        $this->title('Supprime', '1980-00-00', '1970-00-00')->delete();

        $names = collect(TitleDateErrors::list())->pluck('name')->sort()->values()->all();

        $this->assertSame(['Erreur', 'Trimestre'], $names);
        $this->assertSame(2, TitleDateErrors::count());
    }

    public function test_publication_dated_before_a_text_it_contains_is_found(): void
    {
        $text = $this->title('Texte', '1950-00-00', '1990-06-00');

        $before = $this->publication('Avant le texte fr', '1985-03-00');    // avant copyright_fr (1990-06) mais après copyright
        $after = $this->publication('Reedition', '2001-01-01');             // normal
        $sameYear = $this->publication('Meme annee', '1990-01-00');         // 1990-01 avant 1990-06 : certain (mois connus)
        $unknownMonth = $this->publication('Annee seule', '1990-00-00');    // incertain
        $circa = $this->publication('Circa', '1970-circa');                 // non comparé
        $abandoned = $this->publication('Jamais paru', '1960-00-00', 'abandon');
        foreach ([$before, $after, $sameYear, $unknownMonth, $circa, $abandoned] as $p) {
            $this->link($p, $text);
        }

        $rows = collect(PublicationTextDateErrors::list())->keyBy('publication');

        $this->assertEqualsCanonicalizing(['Avant le texte fr', 'Meme annee'], $rows->keys()->all());
        $this->assertCount(1, $rows['Avant le texte fr']->problems);
        $this->assertStringContainsString('1ère parution fr', $rows['Avant le texte fr']->problems[0]);
    }

    public function test_publication_before_the_original_copyright_gets_two_problems(): void
    {
        $text = $this->title('Texte', '1990-06-00', '1995-00-00');
        $p = $this->publication('Trop ancienne', '1980-01-00');
        $this->link($p, $text);

        $row = PublicationTextDateErrors::list()[0];

        $this->assertCount(2, $row->problems);
        $this->assertSame(1, PublicationTextDateErrors::count());
    }

    public function test_reports_pages_and_home_counters(): void
    {
        $text = $this->title('Texte fautif', '1980-00-00', '1970-00-00');
        $p = $this->publication('Publication ancienne', '1960-01-00');
        $this->link($p, $text);
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/textes-dates')
            ->assertOk()->assertSee('Texte fautif')
            ->assertSee("/admin/formulaires/modifier-oeuvre?id={$text->id}", false);
        $this->get('/admin/rapports/publications-dates-textes')
            ->assertOk()->assertSee('Publication ancienne')->assertSee('Texte fautif')
            ->assertSee("/admin/formulaires/modifier-publication?id={$p->id}", false);

        $counters = collect(CriticalReports::counters())->keyBy('url');
        $this->assertSame(1, $counters['/admin/rapports/textes-dates']['count']);
        $this->assertSame(1, $counters['/admin/rapports/publications-dates-textes']['count']);

        $this->get('/admin')->assertOk()->assertSee('/admin/rapports/textes-dates', false)->assertSee('/admin/rapports/publications-dates-textes', false);
    }

    public function test_reports_say_when_nothing_is_wrong(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/textes-dates')->assertOk()->assertSee('Aucune incohérence détectée');
        $this->get('/admin/rapports/publications-dates-textes')->assertOk()->assertSee('Aucune incohérence détectée');
    }
}
