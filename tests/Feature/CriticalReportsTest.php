<?php

namespace Tests\Feature;

use App\Bdfi\Reports\CriticalReports;
use App\Bdfi\Reports\PublicationsWithoutContent;
use App\Bdfi\Reports\VariantErrors;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\TableOfContent;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapport des publications sans contenu et compteurs d'erreurs critiques de l'accueil de l'administration */
class CriticalReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CriticalReports::forget();
    }

    private function publication(string $name, string $status = 'paru'): Publication
    {
        return Publication::create([
            'status' => $status, 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    private function title(string $name, array $extra = []): Title
    {
        return Title::create($extra + [
            'name' => $name, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
    }

    public function test_publications_without_any_content_are_found(): void
    {
        $with = $this->publication('Avec contenu');
        TableOfContent::create(['publication_id' => $with->id, 'title_id' => $this->title('Texte')->id, 'level' => 0, 'order' => 1]);
        $without = $this->publication('Sans contenu');
        $announced = $this->publication('Annoncé sans contenu', 'annonce');
        $this->publication('Jamais paru', 'abandon');

        $ids = PublicationsWithoutContent::query()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$without->id, $announced->id], $ids);
        $this->assertSame(2, PublicationsWithoutContent::count());
    }

    public function test_report_page_lists_them_with_links(): void
    {
        $without = $this->publication('Sans contenu');
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/publications-sans-contenu')
            ->assertOk()
            ->assertSee('Sans contenu')
            ->assertSee("/admin/formulaires/modifier-sommaire?id={$without->id}", false);
    }

    public function test_report_page_says_when_nothing_is_missing(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/publications-sans-contenu')->assertOk()->assertSee('Aucune publication sans contenu');
    }

    public function test_admin_home_shows_the_counters_and_variant_errors_are_counted(): void
    {
        $this->publication('Sans contenu');
        $this->title('Variante orpheline', ['variant_type' => 'traduction']);   // variante sans parent
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->assertSame(1, VariantErrors::count());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Ouvrage sans contenu')
            ->assertSee('Erreurs sur variantes')
            ->assertSee('/admin/rapports/publications-sans-contenu', false)
            ->assertSee('/admin/rapports/erreurs-variantes', false);

        $this->assertSame([1, 1], array_column(CriticalReports::counters(), 'count'));
    }

    public function test_contributor_sees_the_counters_too(): void
    {
        $this->actingAs(User::factory()->role(UserRole::PROPONENT)->create());

        $this->get('/admin')->assertOk()->assertSee('Erreurs critiques à corriger');
    }
}
