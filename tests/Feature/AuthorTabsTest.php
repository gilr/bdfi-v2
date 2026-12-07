<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Filament\Resources\AuthorResource\RelationManagers\PublicationsRelationManager;
use App\Filament\Resources\AuthorResource\RelationManagers\ReferencesRelationManager;
use App\Filament\Resources\AuthorResource\RelationManagers\SignaturesRelationManager;
use App\Filament\Resources\AuthorResource\RelationManagers\TitlesRelationManager;
use App\Filament\Resources\AuthorResource\RelationManagers\WebsitesRelationManager;
use App\Models\Author;
use App\Models\Publication;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglets de la fiche auteur Filament */
class AuthorTabsTest extends TestCase
{
    use RefreshDatabase;

    private function manager(string $class, Author $author)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test($class, ['ownerRecord' => $author, 'pageClass' => EditAuthor::class]);
    }

    private function publication(string $name = 'Silo'): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_references_and_signatures_offer_attach_detach_and_view_but_not_create(): void
    {
        $author = Author::create(['name' => 'Dupont']);
        $other = Author::create(['name' => 'Durand']);
        $author->signatures()->attach($other->id);

        $this->manager(SignaturesRelationManager::class, $author)
            ->assertTableActionExists('attach')
            ->assertTableActionDoesNotExist('create')
            ->assertTableActionExists('view', record: $other)
            ->assertTableActionExists('detach', record: $other);

        $this->manager(ReferencesRelationManager::class, $other)
            ->assertTableActionExists('attach')
            ->assertTableActionDoesNotExist('create')
            ->assertTableActionExists('view', record: $author)
            ->assertTableActionExists('detach', record: $author);
    }

    public function test_empty_references_and_signatures_do_not_offer_create(): void
    {
        $author = Author::create(['name' => 'Dupont']);

        foreach ([ReferencesRelationManager::class, SignaturesRelationManager::class] as $class) {
            $this->manager($class, $author)->assertTableActionDoesNotExist('create');
        }
    }

    public function test_websites_offer_create_and_associate(): void
    {
        $this->manager(WebsitesRelationManager::class, Author::create(['name' => 'Dupont']))
            ->assertTableActionExists('create')
            ->assertTableActionExists('associate');
    }

    public function test_titles_offer_attach_detach_and_view_only(): void
    {
        $author = Author::create(['name' => 'Dupont']);
        $title = Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        $author->titles()->attach($title->id);

        $this->manager(TitlesRelationManager::class, $author)
            ->assertTableActionExists('attach')
            ->assertTableActionExists('view', record: $title)
            ->assertTableActionExists('detach', record: $title)
            ->assertTableActionDoesNotExist('create')
            ->assertTableActionDoesNotExist('edit', record: $title)
            ->assertTableActionDoesNotExist('delete', record: $title);
    }

    public function test_linked_records_can_be_viewed(): void
    {
        $author = Author::create(['name' => 'Dupont']);
        $other = Author::create(['name' => 'Durand']);
        $author->signatures()->attach($other->id);
        $publication = $this->publication();
        $author->publications()->attach($publication->id, ['role' => 'author']);
        $title = Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        $author->titles()->attach($title->id);

        $this->manager(SignaturesRelationManager::class, $author)->mountTableAction('view', $other)->assertHasNoTableActionErrors();
        $this->manager(PublicationsRelationManager::class, $author)->mountTableAction('view', $publication)->assertHasNoTableActionErrors();
        $this->manager(TitlesRelationManager::class, $author)->mountTableAction('view', $title)->assertHasNoTableActionErrors();
    }

    public function test_publications_are_attached_with_a_role_and_the_role_can_be_changed(): void
    {
        $author = Author::create(['name' => 'Dupont']);
        $publication = $this->publication();

        $component = $this->manager(PublicationsRelationManager::class, $author)
            ->assertTableActionDoesNotExist('create')
            ->mountTableAction('attach');
        $names = collect($component->instance()->getMountedTableActionForm()->getFlatComponents(withHidden: true))
            ->map(fn ($c) => method_exists($c, 'getName') ? $c->getName() : null);
        $this->assertTrue($names->contains('role'));

        $this->manager(PublicationsRelationManager::class, $author)
            ->callTableAction('attach', data: ['recordId' => $publication->id, 'role' => 'editor'])
            ->assertHasNoTableActionErrors()
            ->assertTableActionExists('view', record: $publication)
            ->assertTableActionExists('edit', record: $publication)
            ->assertTableActionDoesNotExist('delete', record: $publication);
        $this->assertSame('editor', $author->publications()->first()->pivot->role->value);

        $this->manager(PublicationsRelationManager::class, $author)
            ->callTableAction('edit', $publication, data: ['role' => 'author'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('author', $author->publications()->first()->pivot->role->value);
    }
}
