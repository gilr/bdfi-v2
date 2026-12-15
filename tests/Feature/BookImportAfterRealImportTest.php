<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\BookImport;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Outil d'import : après un import réel, plus de bouton d'import (pas de réimport en doublon),
 * bouton « Autre fichier ? » et lien de réordonnancement si toutes les publications créées sont dans une même collection.
 */
class BookImportAfterRealImportTest extends TestCase
{
    use RefreshDatabase;

    private function realResult(?array $collection): array
    {
        return [
            'dryRun' => false,
            'books' => 1,
            'stats' => ['imported' => 1, 'skipped' => 0, 'already_imported' => 0, 'rolled_back' => 0, 'aborted' => false,
                'created' => [], 'id_mismatches' => [], 'cycles_missing_parent' => []],
            'log' => [],
            'collection' => $collection,
        ];
    }

    public function test_real_import_hides_import_button_and_offers_other_file(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        Livewire::test(BookImport::class)
            ->set('mode', 'real')
            ->set('result', $this->realResult(['id' => 42, 'label' => 'Ailleurs et demain']))
            ->assertSee('Import réel terminé.')
            ->assertSee('Autre fichier ?')
            ->assertSee('/admin/outils/reordonner-collection?collection=42', false)
            ->assertDontSee('Importer</button>', false)
            ->call('import')                       // ignoré tant qu'un autre fichier n'est pas choisi
            ->assertSet('result.dryRun', false)
            ->call('otherFile')
            ->assertSet('result', null)
            ->assertSet('file', '')
            ->assertSet('mode', 'dry-run')
            ->assertSee('Simuler l\'import')
            ->assertDontSee('Autre fichier ?');
    }

    /**
     * Régression : BookImport::import() lit son propre état "realImportDone" dans son garde-fou, avant de
     * renseigner $result. Avec l'ancienne convention Livewire "getRealImportDoneProperty" (propriété calculée
     * mémorisée dès le premier accès de la requête), cette lecture précoce figeait la valeur à false, et le
     * template recevait ensuite cette même valeur périmée malgré le $result mis à jour par le même appel.
     * Passer à une méthode ordinaire (realImportDone()) contourne la mémorisation de Livewire.
     */
    public function test_real_import_done_is_visible_right_after_the_same_import_call(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        $path = storage_path('app/import/__test_empty_import.json');
        File::put($path, '[]');

        try {
            Livewire::test(BookImport::class)
                ->set('file', '__test_empty_import.json')
                ->set('mode', 'real')
                ->set('confirmed', true)
                ->call('import')
                ->assertSet('result.dryRun', false)
                ->assertSee('Import réel terminé.')
                ->assertSee('Autre fichier ?')
                ->assertDontSee('Importer</button>', false);
        } finally {
            File::delete($path);
        }
    }

    public function test_no_reorder_link_without_common_collection(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        Livewire::test(BookImport::class)
            ->set('result', $this->realResult(null))
            ->assertSee('Autre fichier ?')
            ->assertDontSee('reordonner-collection', false);
    }

    public function test_common_collection_requires_all_publications_in_a_single_collection(): void
    {
        $collection = fn (string $name) => Collection::create(['name' => $name, 'shortname' => $name, 'year_start' => 1990,
            'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'is_in_v2beta' => false]);
        $c1 = $collection('Ailleurs et demain');
        $c2 = $collection('Présence du futur');
        [$p1, $p2, $p3] = Publication::factory()->count(3)->create()->all();
        $p1->collections()->attach($c1, ['order' => 1]);
        $p2->collections()->attach($c1, ['order' => 1]);
        $p3->collections()->attach($c2, ['order' => 1]);

        $method = new ReflectionMethod(BookImport::class, 'commonCollection');
        $component = new BookImport();
        $created = fn (Publication ...$ps) => array_map(fn ($p) => ['id' => $p->id], $ps);

        $this->assertSame($c1->id, $method->invoke($component, $created($p1, $p2))['id']);
        $this->assertNull($method->invoke($component, $created($p1, $p3)));       // deux collections
        $p4 = Publication::factory()->create();
        $this->assertNull($method->invoke($component, $created($p1, $p4)));       // une publication hors collection
        $this->assertNull($method->invoke($component, []));
    }
}
