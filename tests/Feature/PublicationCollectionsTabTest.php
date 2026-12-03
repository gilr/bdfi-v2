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
}
