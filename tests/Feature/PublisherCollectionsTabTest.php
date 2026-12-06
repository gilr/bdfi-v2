<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\PublisherResource\Pages\EditPublisher;
use App\Filament\Resources\PublisherResource\RelationManagers\CollectionsRelationManager;
use App\Models\Collection;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglet "Collections de l'éditeur" de la fiche éditeur Filament : créer, voir, modifier (ni associer, ni dissocier) */
class PublisherCollectionsTabTest extends TestCase
{
    use RefreshDatabase;

    private function manager(Publisher $publisher)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test(CollectionsRelationManager::class, ['ownerRecord' => $publisher, 'pageClass' => EditPublisher::class]);
    }

    private function field($form, string $name)
    {
        return collect($form->getFlatComponents(withHidden: true))->first(fn ($c) => $c instanceof \Filament\Forms\Components\Field && $c->getName() === $name);
    }

    private function publisher(): Publisher
    {
        return Publisher::create(['name' => 'Fleuve', 'year_start' => 2000, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
    }

    private function collection(Publisher $publisher): Collection
    {
        return Collection::create(['name' => 'Thriller', 'shortname' => 'Thriller', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'publisher_id' => $publisher->id]);
    }

    public function test_header_offers_create_but_not_associate(): void
    {
        $this->manager($this->publisher())
            ->assertTableActionExists('create')
            ->assertTableActionDoesNotExist('associate');
    }

    public function test_rows_offer_view_and_edit_but_not_dissociate(): void
    {
        $publisher = $this->publisher();
        $collection = $this->collection($publisher);

        $this->manager($publisher)
            ->assertTableActionExists('view', record: $collection)
            ->assertTableActionExists('edit', record: $collection)
            ->assertTableActionDoesNotExist('dissociate', record: $collection);
    }

    public function test_creation_form_fixes_the_publisher_and_disables_the_other_two(): void
    {
        $publisher = $this->publisher();

        $component = $this->manager($publisher)->mountTableAction('create');
        $form = $component->instance()->getMountedTableActionForm();

        $this->assertTrue($this->field($form, 'publisher_id')->isDisabled());
        $this->assertTrue($this->field($form, 'publisher2_id')->isDisabled());
        $this->assertTrue($this->field($form, 'publisher3_id')->isDisabled());
        $component->assertTableActionDataSet(['publisher_id' => $publisher->id]);
    }

    public function test_editing_from_the_tab_keeps_the_publishers_editable(): void
    {
        $publisher = $this->publisher();
        $collection = $this->collection($publisher);

        $component = $this->manager($publisher)->mountTableAction('edit', $collection);
        $form = $component->instance()->getMountedTableActionForm();

        $this->assertFalse($this->field($form, 'publisher_id')->isDisabled());
        $this->assertFalse($this->field($form, 'publisher2_id')->isDisabled());
    }

    public function test_a_collection_created_from_the_tab_belongs_to_the_publisher(): void
    {
        $publisher = $this->publisher();

        $this->manager($publisher)
            ->callTableAction('create', data: [
                'name' => 'Thriller', 'year_start' => 1990,
                'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide',
            ])
            ->assertHasNoTableActionErrors();

        $collection = Collection::where('name', 'Thriller')->firstOrFail();
        $this->assertSame($publisher->id, $collection->publisher_id);
        $this->assertSame('Thriller', $collection->shortname);
    }
}
