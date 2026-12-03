<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\PublicationResource\Pages\EditPublication;
use App\Filament\Resources\PublicationResource\RelationManagers\AuthorsRelationManager;
use App\Filament\Resources\PublicationResource\RelationManagers\CollectionsRelationManager;
use App\Filament\Resources\PublicationResource\RelationManagers\TitlesRelationManager;
use App\Models\Author;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\TableOfContent;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Listes de recherche et rattachements de l'action "attacher" dans la fiche publication Filament */
class AttachSearchTest extends TestCase
{
    use RefreshDatabase;

    private function publication(string $name): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    private function title(string $name): Title
    {
        return Title::create(['name' => $name, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
    }

    /** Texte déjà présent dans trois publications (ouvrage dupliqué), avec un id différent de ceux des liens (1 à 3) */
    private function titleInSeveralPublications(): Title
    {
        for ($i = 0; $i < 9; $i++) {
            $this->title("Autre texte {$i}");
        }
        $title = $this->title('Silo');
        foreach (['Silo', 'Silo', 'Silo'] as $name) {
            TableOfContent::create(['publication_id' => $this->publication($name)->id, 'title_id' => $title->id, 'level' => 0, 'order' => 1]);
        }

        return $title;
    }

    /** Résultats de la recherche du champ "attacher" d'un onglet */
    private function searchResults(string $manager, Publication $owner, string $search): array
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        $component = Livewire::test($manager, ['ownerRecord' => $owner, 'pageClass' => EditPublication::class])
            ->mountTableAction('attach');
        $select = collect($component->instance()->getMountedTableActionForm()->getFlatComponents())
            ->first(fn ($c) => method_exists($c, 'getSearchResults'));

        return $select->getSearchResults($search);
    }

    public function test_a_text_present_in_several_publications_is_listed_once_with_its_own_id(): void
    {
        $title = $this->titleInSeveralPublications();

        $results = $this->searchResults(TitlesRelationManager::class, $this->publication('Autre ouvrage'), 'Silo');

        $this->assertSame([$title->id], array_keys($results));
    }

    public function test_attaching_a_text_present_elsewhere_links_that_very_text(): void
    {
        $title = $this->titleInSeveralPublications();
        $target = $this->publication('Autre ouvrage');
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        Livewire::test(TitlesRelationManager::class, ['ownerRecord' => $target, 'pageClass' => EditPublication::class])
            ->callTableAction('attach', data: ['recordId' => $title->id, 'order' => 1, 'level' => 0])
            ->assertHasNoTableActionErrors();

        $this->assertSame([$title->id], TableOfContent::where('publication_id', $target->id)->pluck('title_id')->all());
    }

    public function test_the_order_of_a_link_defaults_to_one(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $owner = $this->publication('Cible');

        foreach ([TitlesRelationManager::class, CollectionsRelationManager::class] as $manager) {
            Livewire::test($manager, ['ownerRecord' => $owner, 'pageClass' => EditPublication::class])
                ->mountTableAction('attach')
                ->assertTableActionDataSet(['order' => 1]);
        }
    }

    public function test_an_author_present_in_several_publications_is_listed_once_with_its_own_id(): void
    {
        Author::create(['name' => 'Autre', 'first_name' => 'Un']);
        $author = Author::create(['name' => 'Howey', 'first_name' => 'Hugh']);
        foreach (['A', 'B', 'C'] as $name) {
            $this->publication($name)->authors()->attach($author->id, ['role' => 'author']);
        }

        $results = $this->searchResults(AuthorsRelationManager::class, $this->publication('Autre ouvrage'), 'Howey');

        $this->assertSame([$author->id], array_keys($results));
    }

    public function test_a_collection_present_in_several_publications_is_listed_once_with_its_own_id(): void
    {
        Collection::create(['name' => 'Autre', 'shortname' => 'Autre', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'is_in_v2beta' => false]);
        $collection = Collection::create(['name' => 'Thriller', 'shortname' => 'Thriller', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'is_in_v2beta' => false]);
        foreach (['A', 'B', 'C'] as $i => $name) {
            $this->publication($name)->collections()->attach($collection->id, ['order' => $i + 1]);
        }

        $results = $this->searchResults(CollectionsRelationManager::class, $this->publication('Autre ouvrage'), 'Thriller');

        $this->assertSame([$collection->id], array_keys($results));
    }
}
