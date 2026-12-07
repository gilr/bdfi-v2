<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Filament\Resources\AuthorResource\RelationManagers\PublicationsRelationManager as AuthorPublications;
use App\Filament\Resources\AuthorResource\RelationManagers\WebsitesRelationManager;
use App\Filament\Resources\CollectionResource\Pages\EditCollection;
use App\Filament\Resources\CollectionResource\RelationManagers\PublicationsRelationManager as CollectionPublications;
use App\Filament\Resources\CollectionResource\RelationManagers\SubcollectionsRelationManager;
use App\Models\Author;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Publications annoncées rattachables depuis l'auteur et la collection ; pas de suppression à distance d'un élément lié */
class LinkedTabsSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function manager(string $class, $owner, string $page)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test($class, ['ownerRecord' => $owner, 'pageClass' => $page]);
    }

    private function announced(): Publication
    {
        return Publication::create([
            'status' => 'annonce', 'name' => 'Bientôt', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2027-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_an_announced_publication_can_be_attached_to_an_author_and_is_listed(): void
    {
        $author = Author::create(['name' => 'Dupont']);
        $publication = $this->announced();

        $this->manager(AuthorPublications::class, $author, EditAuthor::class)
            ->callTableAction('attach', data: ['recordId' => $publication->id, 'role' => 'author'])
            ->assertHasNoTableActionErrors()
            ->assertCanSeeTableRecords([$publication]);
    }

    public function test_an_announced_publication_can_be_attached_to_a_collection_and_is_listed(): void
    {
        $collection = Collection::create(['name' => 'Thriller', 'shortname' => 'Thriller', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);
        $publication = $this->announced();

        $this->manager(CollectionPublications::class, $collection, EditCollection::class)
            ->callTableAction('attach', data: ['recordId' => $publication->id, 'order' => 1])
            ->assertHasNoTableActionErrors()
            ->assertCanSeeTableRecords([$publication]);
    }

    public function test_only_author_websites_can_be_deleted_from_their_parent(): void
    {
        $author = Author::create(['name' => 'Dupont']);
        $this->manager(WebsitesRelationManager::class, $author, EditAuthor::class)
            ->assertTableActionExists("edit")
            ->assertTableActionExists('delete')
            ->assertTableActionDoesNotExist('forceDelete')
            ->assertTableActionDoesNotExist('restore');

        $parent = Collection::create(['name' => 'Thriller', 'shortname' => 'Thriller', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);
        $child = Collection::create(['name' => 'Noir', 'shortname' => 'Noir', 'parent_id' => $parent->id, 'year_start' => 1990,
            'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);
        $this->manager(SubcollectionsRelationManager::class, $parent, EditCollection::class)
            ->assertTableActionDoesNotExist('delete', record: $child);
    }
}
