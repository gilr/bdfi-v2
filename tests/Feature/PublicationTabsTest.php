<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\PublicationResource\Pages\EditPublication;
use App\Filament\Resources\PublicationResource\RelationManagers\AuthorsRelationManager;
use App\Filament\Resources\PublicationResource\RelationManagers\ReprintsRelationManager;
use App\Filament\Resources\PublicationResource\RelationManagers\TitlesRelationManager;
use App\Models\Author;
use App\Models\Publication;
use App\Models\Reprint;
use App\Models\Title;
use App\Models\User;
use Filament\Forms\Components\Field;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglets Auteurs, Sommaire et Retirages de la fiche publication Filament */
class PublicationTabsTest extends TestCase
{
    use RefreshDatabase;

    private function manager(string $class, Publication $publication)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test($class, ['ownerRecord' => $publication, 'pageClass' => EditPublication::class]);
    }

    private function publication(string $name = 'Silo'): Publication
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

    public function test_authors_can_be_created_with_a_role_and_edited_apart_from_the_role(): void
    {
        $p = $this->publication();
        $country = \App\Models\Country::create(['name' => 'France', 'nationality' => 'française', 'code' => 'FR', 'internal_order' => 1]);

        $this->manager(AuthorsRelationManager::class, $p)
            ->assertTableActionExists('create')
            ->callTableAction('create', data: ['name' => 'Dupont', 'first_name' => 'Jean', 'role' => 'editor', 'country_id' => $country->id,
                'is_visible' => true, 'is_pseudonym' => false, 'gender' => '?', 'alt_names' => 'Dupont', 'quality' => 'vide'])
            ->assertHasNoTableActionErrors();

        $author = Author::where('name', 'Dupont')->firstOrFail();
        $this->assertSame('editor', $p->authors()->first()->pivot->role->value);

        $this->manager(AuthorsRelationManager::class, $p)
            ->assertTableActionExists('edit', record: $author)
            ->assertTableActionExists('changeRole', record: $author)
            ->assertTableActionExists('attach')
            ->assertTableActionExists('detach', record: $author)
            ->callTableAction('edit', $author, data: ['name' => 'Dupond'])
            ->assertHasNoTableActionErrors()
            ->callTableAction('changeRole', $author, data: ['role' => 'author'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Dupond', $author->fresh()->name);
        $this->assertSame('author', $p->authors()->first()->pivot->role->value);
    }

    public function test_a_title_can_be_created_from_the_summary_with_its_positions(): void
    {
        $p = $this->publication();

        $this->manager(TitlesRelationManager::class, $p)
            ->assertTableActionExists('create')
            ->assertTableActionExists('attach')
            ->callTableAction('create', data: [
                'name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier', 'is_genre' => 'oui', 'genre_stat' => 'sf',
                'target_audience' => 'inconnu', 'order' => 2, 'level' => 1, 'start_page' => '9', 'end_page' => '120',
            ])
            ->assertHasNoTableActionErrors();

        $title = Title::where('name', 'Silo')->firstOrFail();
        $pivot = $p->titles()->first()->pivot;
        $this->assertSame($title->id, $p->titles()->first()->id);
        $this->assertEquals(2, $pivot->order);
        $this->assertEquals(1, $pivot->level);
        $this->assertSame('9', $pivot->start_page);

        $this->manager(TitlesRelationManager::class, $p)
            ->assertTableActionExists('edit', record: $title)
            ->assertTableActionExists('detach', record: $title);
    }

    public function test_reprints_cannot_be_associated_or_dissociated_but_can_be_edited(): void
    {
        $p = $this->publication();
        $reprint = Reprint::create(['publication_id' => $p->id, 'approximate_parution' => '1990-05-12', 'ai' => '1990-05-12', 'is_verified' => false]);

        $this->manager(ReprintsRelationManager::class, $p)
            ->assertTableActionDoesNotExist('associate')
            ->assertTableActionDoesNotExist('dissociate', record: $reprint)
            ->assertTableActionExists('create')
            ->assertTableActionExists('view', record: $reprint)
            ->assertTableActionExists('edit', record: $reprint);
    }

    public function test_reprint_creation_form_shows_the_current_publication_locked_and_fills_the_slug(): void
    {
        $p = $this->publication();

        $component = $this->manager(ReprintsRelationManager::class, $p)->mountTableAction('create');
        $form = $component->instance()->getMountedTableActionForm();
        $select = $this->field($form, 'publication_id');

        $this->assertFalse($select->isHidden());
        $this->assertTrue($select->isDisabled());
        $component->assertTableActionDataSet(['publication_id' => $p->id]);

        $component->setTableActionData(['approximate_parution' => '1990-05-12']);
        $this->assertNotEmpty($component->instance()->mountedTableActionsData[0]['slug'] ?? null);

        $this->manager(ReprintsRelationManager::class, $p)
            ->callTableAction('create', data: ['approximate_parution' => '1990-05-12', 'ai' => '1990-05-12', 'is_verified' => false, 'slug' => 'silo-retirage-1990'])
            ->assertHasNoTableActionErrors();
        $this->assertSame($p->id, Reprint::firstOrFail()->publication_id);
    }
}
