<?php

namespace Tests\Feature;

use App\Bdfi\AuthorCounters;
use App\Bdfi\Translators\TranslatorLinker;
use App\Enums\UserRole;
use App\Livewire\TranslatorControlReport;
use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/** Traducteurs, étape 12 : rapport de contrôle et corrections ; étape 13 : table translators supprimée */
class TranslatorControlReportTest extends TestCase
{
    use RefreshDatabase;

    private Author $collon;

    protected function setUp(): void
    {
        parent::setUp();
        Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        $this->as(UserRole::ADMIN);
        $this->collon = $this->author('Collon', 'Hélène');
    }

    private function as(UserRole $role): void
    {
        $this->actingAs(User::factory()->role($role)->create());
    }

    private function author(string $name, string $firstName): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'country_id' => Country::unknownId(),
            'nom_bdfi' => mb_strtoupper($name) . " $firstName", 'gender' => '?', 'quality' => 'vide', 'is_visible' => true]);
    }

    private function title(string $name, ?string $translators): Title
    {
        return Title::create(['name' => $name, 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $translators,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
    }

    private function links(Title $title): array
    {
        return $title->translatorAuthors()->pluck('authors.name')->all();
    }

    public function test_page_is_clean_when_everything_is_linked(): void
    {
        $this->title('Juste', 'COLLON Hélène & ?');
        $this->get('/admin/rapports/traducteurs-controle')->assertOk()->assertSee('Aucun écart');
        $this->get('/admin/rapports')->assertOk()->assertSee('rapports/traducteurs-controle', false);
    }

    public function test_name_without_record_is_created_alone(): void
    {
        $title = $this->title('Premier', "D'HOOGHE Jean & COLLON Hélène");
        $second = $this->title('Second', "D'HOOGHE Jean");
        $other = $this->title('Autre', 'INCONNU Paul');
        $key = collect(TranslatorLinker::plan()['create'])->search(fn ($new) => $new['nom_bdfi'] === "D'HOOGHE Jean");

        $report = Livewire::test(TranslatorControlReport::class)
            ->assertSee("D'HOOGHE Jean")->assertSee('INCONNU Paul')->assertSee('Premier')
            ->assertSee('/admin/formulaires/modifier-oeuvre?id=' . $title->id, false)
            ->call('createPerson', $key)
            ->assertSee('rattachée à 2 œuvre(s)')->assertSee('INCONNU Paul');

        $new = Author::where('nom_bdfi', "D'HOOGHE Jean")->sole();
        $this->assertSame([false, 2], [$new->is_author, $new->translations_count]);
        $this->assertSame(["D'Hooghe", 'Collon'], $this->links($title));
        $this->assertSame(["D'Hooghe"], $this->links($second));
        $this->assertSame([], $this->links($other));
        $this->assertSame(0, Author::where('name', 'Inconnu')->count());

        // Deuxième clic (page restée ouverte) : pas de seconde fiche
        $report->call('createPerson', $key)->assertSee("n'est plus à créer");
        $this->assertSame(1, Author::where('nom_bdfi', "D'HOOGHE Jean")->count());
    }

    public function test_stale_links_are_shown_and_fixed_without_creating_records(): void
    {
        $girard = $this->author('Girard', 'Olivier');
        $missing = $this->title('Sans liaison', 'COLLON Hélène');
        $wrong = $this->title('Mauvaise liaison', 'COLLON Hélène');
        $this->title('Sans fiche', 'INCONNU Paul');
        DB::table('title_translator')->where('title_id', $missing->id)->delete();
        DB::table('title_translator')->where('title_id', $wrong->id)->update(['author_id' => $girard->id]);
        AuthorCounters::refreshAll();
        $count = Author::count();

        Livewire::test(TranslatorControlReport::class)
            ->assertSee('Sans liaison')->assertSee('Mauvaise liaison')->assertSee('Girard, Olivier')
            ->assertSee('>à ajouter<', false)->assertSee('>à retirer<', false)
            ->call('linkExisting')->assertSee('2 liaison(s) ajoutée(s), 1 retirée(s)')->assertDontSee('>à retirer<', false);

        $this->assertSame(['Collon'], $this->links($missing));
        $this->assertSame(['Collon'], $this->links($wrong));
        $this->assertSame([2, 0], [$this->collon->fresh()->translations_count, $girard->fresh()->translations_count]);
        $this->assertSame($count, Author::count());
        $this->assertSame([], AuthorCounters::differences());
    }

    public function test_link_to_a_deleted_record_is_reported(): void
    {
        $this->title('Orpheline', 'COLLON Hélène');
        DB::table('authors')->where('id', $this->collon->id)->update(['deleted_at' => now()]);

        Livewire::test(TranslatorControlReport::class)->assertSee('fiche supprimée')->assertSee('COLLON Hélène');
    }

    public function test_ambiguous_name_is_listed(): void
    {
        $this->author('Martin', 'Jean');
        $this->author('Martin', 'Jean');
        $this->title('Ambiguë', 'MARTIN Jean');

        Livewire::test(TranslatorControlReport::class)->assertSee('Noms à préciser : 1')->assertSee('MARTIN Jean')->assertSee('Ambiguë');
    }

    public function test_wrong_counters_are_shown_and_fixed(): void
    {
        $this->title('Juste', 'COLLON Hélène');
        DB::table('authors')->where('id', $this->collon->id)->update(['translations_count' => 7]);

        Livewire::test(TranslatorControlReport::class)->assertSee('7 → 1')
            ->call('fixCounters')->assertSee('Compteurs corrigés')->assertSee('Aucun écart');
        $this->assertSame(1, $this->collon->fresh()->translations_count);
    }

    public function test_only_administrators_can_fix(): void
    {
        $title = $this->title('Sans liaison', 'COLLON Hélène & INCONNU Paul');
        DB::table('title_translator')->where('title_id', $title->id)->delete();
        $this->as(UserRole::MEMBER);

        Livewire::test(TranslatorControlReport::class)->assertSee('INCONNU Paul')->assertSee('réservées aux administrateurs')
            ->assertDontSee('Créer la fiche')->assertDontSee('Corriger les');
        foreach ([['linkExisting'], ['fixCounters'], ['createPerson', 'x']] as $call) {
            Livewire::test(TranslatorControlReport::class)->call(...$call)->assertForbidden();
        }
        $this->assertSame([], $this->links($title));
    }

    public function test_translators_table_is_gone(): void
    {
        $this->assertFalse(Schema::hasTable('translators'));
        $this->get('/admin/telechargements')->assertOk()->assertDontSee('telechargements/Translator');
        $this->get('/admin/telechargements/Translator')->assertRedirect('/admin/telechargements');
    }
}
