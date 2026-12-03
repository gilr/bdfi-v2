<?php

namespace Tests\Feature;

use App\Bdfi\Reports\AuthorDateErrors;
use App\Bdfi\Reports\CriticalReports;
use App\Models\Author;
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

        // Les annoncées ne sont pas critiques : listées à part, non comptées
        $this->assertSame([$without->id], $ids);
        $this->assertSame(1, PublicationsWithoutContent::count());
        $this->assertSame([$announced->id], PublicationsWithoutContent::announcedQuery()->pluck('id')->all());
    }

    public function test_report_page_lists_announced_publications_apart(): void
    {
        $this->publication('Future sans contenu', 'annonce');
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/publications-sans-contenu')
            ->assertOk()
            ->assertSee('Aucune publication sans contenu')
            ->assertSee('Future sans contenu')
            ->assertSee('non critique');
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
        Author::create(['name' => 'Erronée', 'birth_date' => '1901-06-31']);    // 31 juin
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->assertSame(1, VariantErrors::count());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Publis sans contenu')
            ->assertSee('Erreurs sur variantes')
            ->assertSee('Dates texte fr avant vo')
            ->assertSee('Dates publi avant contenu')
            ->assertSee('Pbs type publi / contenu')
            ->assertSee('Dates auteurs erronées')
            ->assertSee('/admin/rapports/publications-sans-contenu', false)
            ->assertSee('/admin/rapports/erreurs-variantes', false)
            ->assertSee('/admin/rapports/dates-bizarres', false);

        $this->assertSame([1, 1, 1, 0, 0, 0], array_column(CriticalReports::counters(), 'count'));
    }

    public function test_author_date_errors_are_detected(): void
    {
        $nextYear = (int) date('Y') + 1;
        $cases = [
            // nom => [naissance, décès, nombre de problèmes attendus]
            'Correct'          => ['1920-05-12', '1990-11-03', 0],
            'Inconnues'        => [null, '0000-00-00', 0],
            'Annee seule'      => ['1920-00-00', '1990-00-00', 0],
            'Circa'            => ['-800-circa', '-700-circa', 0],
            'Bissextile'       => ['2000-02-29', null, 0],
            'Agee'             => ['1887-09-25', '1992-00-00', 0],          // 105 ans : vraisemblable
            'Juin31'           => ['1901-06-31', '1974-10-10', 1],
            'Fevrier29'        => ['1900-02-29', '1970-01-01', 1],          // 1900 non bissextile
            'Format'           => ['1880-07-1O', '1969-09-17', 1],
            'Mois13'           => ['1950-13-01', null, 1],
            'JourSansMois'     => ['1950-00-15', null, 1],
            'Futur'            => ['1945-11-12', "$nextYear-01-01", 1],    // décès l'an prochain
            'Inverse'          => ['1987-03-05', '1902-10-25', 1],
            'Centenaire'       => ['1824-07-20', '2014-07-13', 1],          // 190 ans
            'Precoce'          => ['1990-01-01', '2000-01-01', 1],          // 10 ans
        ];
        foreach ($cases as $name => [$birth, $death]) {
            Author::create(['name' => $name, 'birth_date' => $birth, 'date_death' => $death]);
        }
        Author::create(['name' => 'Supprimee', 'birth_date' => '1901-06-31'])->delete();   // exclue

        $found = collect(AuthorDateErrors::list())->keyBy('name');

        foreach ($cases as $name => [, , $expected]) {
            $problems = $found[$name]->problems ?? [];
            $this->assertCount($expected, $problems, "$name : " . implode(' | ', $problems));
        }
        $this->assertFalse($found->has('Supprimee'));
        $this->assertSame(["Date de naissance : le 31 juin 1901 n'existe pas (juin : 30 jours)"], $found['Juin31']->problems);
        $this->assertSame(['Naissance postérieure au décès'], $found['Inverse']->problems);
        $this->assertSame(['Décès dans le futur'], $found['Futur']->problems);
        $this->assertSame(count($found), AuthorDateErrors::count());
    }

    public function test_contributor_sees_the_counters_too(): void
    {
        $this->actingAs(User::factory()->role(UserRole::PROPONENT)->create());

        $this->get('/admin')->assertOk()->assertSee('Erreurs critiques à corriger');
    }
}
