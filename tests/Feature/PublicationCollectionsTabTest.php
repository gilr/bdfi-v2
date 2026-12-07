<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\PublicationResource\Pages\ViewPublication;
use App\Filament\Resources\PublicationResource\RelationManagers\CollectionsRelationManager;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglet "Collections" de la fiche publication Filament : création d'une collection avec son rattachement */
class PublicationCollectionsTabTest extends TestCase
{
    use RefreshDatabase;

    private function publication(): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => 'Silo', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_a_collection_created_from_the_tab_is_attached_with_order_and_number(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $p = $this->publication();

        Livewire::test(CollectionsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => EditPublication::class])
            ->callTableAction('create', data: [
                'name' => 'Thriller', 'shortname' => 'Thriller', 'year_start' => 1990,
                'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide',
                'order' => 3, 'number' => '12',
            ])
            ->assertHasNoTableActionErrors();

        $collection = Collection::where('name', 'Thriller')->firstOrFail();
        $this->assertFalse((bool) $collection->is_in_v2beta);
        $pivot = $p->collections()->first()->pivot;
        $this->assertSame($collection->id, $p->collections()->first()->id);
        $this->assertEquals(3, $pivot->order);
        $this->assertSame('12', $pivot->number);
    }

    public function test_attach_search_shows_the_publisher_of_each_collection(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $p = $this->publication();
        $publisher = \App\Models\Publisher::create(['name' => 'Fleuve', 'year_start' => 2000, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
        Collection::create(['name' => 'Thriller', 'shortname' => 'Thriller', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'publisher_id' => $publisher->id]);

        $component = Livewire::test(CollectionsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => EditPublication::class])
            ->mountTableAction('attach');
        $select = collect($component->instance()->getMountedTableActionForm()->getFlatComponents(withHidden: true))
            ->first(fn ($c) => $c instanceof \Filament\Forms\Components\Select && $c->getName() === 'recordId');

        $this->assertSame(['Thriller (Fleuve)'], array_values($select->getSearchResults('Thri')));
    }

    public function test_short_name_defaults_to_the_name_without_parent_and_is_required_with_one(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $p = $this->publication();
        $data = ['year_start' => 1990, 'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier',
            'quality' => 'vide', 'order' => 1];
        $parent = Collection::create(['name' => 'Parente', 'shortname' => 'Parente', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'is_in_v2beta' => false]);

        // Sans parent : le nom court vide reprend le nom
        Livewire::test(CollectionsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => EditPublication::class])
            ->callTableAction('create', data: $data + ['name' => 'Thriller'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('Thriller', Collection::where('name', 'Thriller')->firstOrFail()->shortname);

        // Avec un parent : le nom court est obligatoire
        Livewire::test(CollectionsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => EditPublication::class])
            ->callTableAction('create', data: $data + ['name' => 'Sous-groupe', 'parent_id' => $parent->id])
            ->assertHasTableActionErrors(['shortname' => 'required']);
        $this->assertNull(Collection::where('name', 'Sous-groupe')->first());
    }
}
