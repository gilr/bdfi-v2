<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\CollectionResource\Pages\EditCollection;
use App\Filament\Resources\CollectionResource\RelationManagers\PublicationsRelationManager;
use App\Filament\Resources\CollectionResource\RelationManagers\SubcollectionsRelationManager;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\Publisher;
use App\Models\User;
use Filament\Forms\Components\Field;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglets "Sous-collections" et "Publications" de la fiche collection Filament */
class CollectionTabsTest extends TestCase
{
    use RefreshDatabase;

    private function manager(string $class, Collection $collection)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test($class, ['ownerRecord' => $collection, 'pageClass' => EditCollection::class]);
    }

    private function publisher(string $name): Publisher
    {
        return Publisher::create(['name' => $name, 'year_start' => 2000, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
    }

    private function collection(string $name = 'Thriller', array $extra = []): Collection
    {
        return Collection::create($extra + ['name' => $name, 'shortname' => $name, 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);
    }

    private function publication(string $name): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    private function field($form, string $name)
    {
        return collect($form->getFlatComponents(withHidden: true))->first(fn ($c) => $c instanceof Field && $c->getName() === $name);
    }

    public function test_subcollections_offer_create_and_view_but_not_associate_or_dissociate(): void
    {
        $parent = $this->collection();
        $child = $this->collection('Sous-groupe', ['parent_id' => $parent->id]);

        $this->manager(SubcollectionsRelationManager::class, $parent)
            ->assertTableActionExists('create')
            ->assertTableActionDoesNotExist('associate')
            ->assertTableActionExists('view', record: $child)
            ->assertTableActionDoesNotExist('dissociate', record: $child);
    }

    public function test_subcollection_creation_form_fixes_the_parent_and_copies_the_publishers(): void
    {
        $fleuve = $this->publisher('Fleuve');
        $denoel = $this->publisher('Denoël');
        $parent = $this->collection('Thriller', ['publisher_id' => $fleuve->id, 'publisher2_id' => $denoel->id]);

        $component = $this->manager(SubcollectionsRelationManager::class, $parent)->mountTableAction('create');
        $form = $component->instance()->getMountedTableActionForm();

        $this->assertTrue($this->field($form, 'parent_id')->isDisabled());
        $this->assertFalse($this->field($form, 'publisher_id')->isDisabled());
        $component->assertTableActionDataSet([
            'parent_id' => $parent->id, 'publisher_id' => $fleuve->id, 'publisher2_id' => $denoel->id, 'publisher3_id' => null,
        ]);
    }

    public function test_a_subcollection_created_from_the_tab_has_the_parent_and_its_publishers(): void
    {
        $fleuve = $this->publisher('Fleuve');
        $parent = $this->collection('Thriller', ['publisher_id' => $fleuve->id]);

        $this->manager(SubcollectionsRelationManager::class, $parent)
            ->callTableAction('create', data: [
                'name' => 'Noir', 'shortname' => 'Noir', 'parent_id' => $parent->id, 'publisher_id' => $fleuve->id, 'year_start' => 1991,
                'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide',
            ])
            ->assertHasNoTableActionErrors();

        $child = Collection::where('name', 'Noir')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame($fleuve->id, $child->publisher_id);
    }

    /** Deux niveaux au plus : pas de sous-collection sous une collection qui a déjà un parent */
    public function test_a_third_level_cannot_be_created_from_the_tab(): void
    {
        $top = $this->collection();
        $sub = $this->collection('Sous-groupe', ['parent_id' => $top->id]);

        $this->manager(SubcollectionsRelationManager::class, $top)->assertTableActionVisible('create');
        $this->manager(SubcollectionsRelationManager::class, $sub)->assertTableActionHidden('create')
            ->assertSee('elle ne peut pas avoir de sous-collections');
    }

    public function test_the_parent_must_be_a_top_level_collection(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $top = $this->collection('Thriller');
        $sub = $this->collection('Thriller, noir', ['parent_id' => $top->id]);
        $free = $this->collection('Thriller libre');
        $edit = fn (Collection $c) => Livewire::test(EditCollection::class, ['record' => $c->getRouteKey()]);
        $parentField = fn ($component) => $this->field($component->instance()->getForm('form'), 'parent_id');

        // Seules les collections sans parent sont proposées, sauf elle-même
        $this->assertSame([$top->id], array_keys($parentField($edit($free))->getSearchResults('Thriller')));

        $edit($free)->fillForm(['parent_id' => $sub->id])->call('save')->assertHasFormErrors(['parent_id']);
        $edit($free)->fillForm(['parent_id' => $free->id])->call('save')->assertHasFormErrors(['parent_id']);
        $this->assertNull($free->fresh()->parent_id);

        // Une collection qui a des sous-collections ne peut pas recevoir de parent
        $component = $edit($top);
        $this->assertTrue($parentField($component)->isDisabled());
        $component->set('data.parent_id', $free->id)->call('save');
        $this->assertNull($top->fresh()->parent_id);

        $edit($free)->fillForm(['parent_id' => $top->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame($top->id, $free->fresh()->parent_id);

        // Troisième niveau déjà en base : la fiche reste modifiable, et son parent retirable
        $third = $this->collection('Troisième', ['parent_id' => $sub->id]);
        $edit($third)->fillForm(['name' => 'Troisième bis'])->call('save')->assertHasNoFormErrors();
        $this->assertSame($sub->id, $third->fresh()->parent_id);
        $edit($sub)->fillForm(['parent_id' => $free->id])->call('save')->assertHasFormErrors(['parent_id']);
        $edit($third)->fillForm(['parent_id' => null])->call('save')->assertHasNoFormErrors();
        $this->assertNull($third->fresh()->parent_id);
    }

    public function test_publications_can_be_attached_with_order_and_number_and_detached(): void
    {
        $collection = $this->collection();
        $publication = $this->publication('Silo');

        $component = $this->manager(PublicationsRelationManager::class, $collection)->mountTableAction('attach');
        $form = $component->instance()->getMountedTableActionForm();
        $this->assertSame('Ordre', $this->field($form, 'order')->getLabel());
        $this->assertSame('Numéro', $this->field($form, 'number')->getLabel());
        $component->assertTableActionDataSet(['order' => 1]);

        $this->manager(PublicationsRelationManager::class, $collection)
            ->callTableAction('attach', data: ['recordId' => $publication->id, 'order' => 2, 'number' => '14'])
            ->assertHasNoTableActionErrors()
            ->assertTableActionExists('detach', record: $publication);

        $pivot = $collection->publications()->first()->pivot;
        $this->assertEquals(2, $pivot->order);
        $this->assertSame('14', $pivot->number);
    }

    public function test_view_form_shows_order_and_number_first_with_their_labels(): void
    {
        $collection = $this->collection();
        $publication = $this->publication('Silo');
        $collection->publications()->attach($publication->id, ['order' => 3, 'number' => '9']);

        $component = $this->manager(PublicationsRelationManager::class, $collection)->mountTableAction('view', $publication);
        $form = $component->instance()->getMountedTableActionForm();

        $names = collect($form->getFlatComponents(withHidden: true))->filter(fn ($c) => $c instanceof Field)->map->getName()->values();
        $this->assertSame(['order', 'number'], $names->take(2)->all());
        $this->assertSame('Ordre', $this->field($form, 'order')->getLabel());
        $component->assertTableActionDataSet(['order' => 3, 'number' => '9']);
    }

    public function test_order_and_number_can_be_changed_from_the_row(): void
    {
        $collection = $this->collection();
        $publication = $this->publication('Silo');
        $collection->publications()->attach($publication->id, ['order' => 1, 'number' => '1']);

        $this->manager(PublicationsRelationManager::class, $collection)
            ->assertTableActionExists('edit', record: $publication)
            ->callTableAction('edit', $publication, data: ['order' => 5, 'number' => '7'])
            ->assertHasNoTableActionErrors();

        $pivot = $collection->publications()->first()->pivot;
        $this->assertEquals(5, $pivot->order);
        $this->assertSame('7', $pivot->number);
    }
}
