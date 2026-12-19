<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Labs : essais de mise en forme de la page collection */
class LabCollectionsTest extends TestCase
{
    use RefreshDatabase;

    private function collection(string $name, string $slug): Collection
    {
        $collection = Collection::create(['name' => $name, 'shortname' => $name, 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'is_in_v2beta' => false]);
        $collection->forceFill(['slug' => $slug])->save();

        return $collection;
    }

    /** Modèles d'essai présents dans le dossier des formes (hors « actuelle ») */
    private function trialForms(): array
    {
        $forms = array_map(fn ($f) => basename($f, '.blade.php'),
            glob(resource_path('views/admin/labs/collections/formes/*.blade.php')));

        return array_values(array_diff($forms, ['actuelle']));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create());
    }

    public function test_index_lists_samples_forms_and_search(): void
    {
        $this->collection('Anticipation', 'anticipation-3');
        $this->collection('Lunes d\'encre', 'lunes-d-encre');
        $this->collection('Lunes de sang', 'lunes-de-sang');

        $this->get('/admin/labs/collections')
            ->assertOk()
            ->assertSee('/admin/labs/collections/anticipation-3', false)
            ->assertSee('/admin/labs/collections/anticipation-3?forme=' . $this->trialForms()[0], false)
            ->assertDontSee('lunes-de-sang', false);

        $this->get('/admin/labs/collections?collection=Lunes')
            ->assertOk()
            ->assertSee('/admin/labs/collections/lunes-de-sang', false);

        $this->get('/admin/labs/collections?collection=anticipation-3')
            ->assertRedirect('/admin/labs/collections/anticipation-3');
    }

    public function test_page_renders_each_form_and_falls_back_to_current(): void
    {
        $this->collection('Anticipation', 'anticipation-3');

        foreach (['actuelle', ...$this->trialForms(), 'inconnue', '../../front/layout'] as $form) {
            $this->get('/admin/labs/collections/anticipation-3?forme=' . urlencode($form))
                ->assertOk()
                ->assertSee('essai de mise en forme')
                ->assertSee('Anticipation');
        }

        $this->get('/admin/labs/collections/absente')->assertNotFound();
    }
}
