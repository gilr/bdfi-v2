<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\TitleResource\Pages\EditTitle;
use App\Filament\Resources\TitleResource\RelationManagers\AuthorsRelationManager;
use App\Filament\Resources\TitleResource\RelationManagers\CyclesRelationManager;
use App\Filament\Resources\TitleResource\RelationManagers\PublicationsRelationManager;
use App\Filament\Resources\TitleResource\RelationManagers\VariantsRelationManager;
use App\Models\Author;
use App\Models\Cycle;
use App\Models\Publication;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglets de la fiche oeuvre (title) Filament */
class TitleTabsTest extends TestCase
{
    use RefreshDatabase;

    private function manager(string $class, Title $title)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test($class, ['ownerRecord' => $title, 'pageClass' => EditTitle::class]);
    }

    private function title(string $name = 'Silo', array $extra = []): Title
    {
        return Title::create($extra + ['name' => $name, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
    }

    private function publication(): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => 'Silo', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_authors_cannot_be_deleted_from_the_title(): void
    {
        $title = $this->title();
        $author = Author::create(['name' => 'Dupont']);
        $title->authors()->attach($author->id);

        $this->manager(AuthorsRelationManager::class, $title)
            ->assertTableActionExists('attach')
            ->assertTableActionExists('detach', record: $author)
            ->assertTableActionExists('view', record: $author)
            ->assertTableActionDoesNotExist('delete', record: $author)
            ->assertTableActionDoesNotExist('forceDelete', record: $author)
            ->assertTableActionDoesNotExist('create');
    }

    public function test_cycles_allow_link_changes_but_not_cycle_changes(): void
    {
        $title = $this->title();
        $cycle = Cycle::create(['name' => 'Le Cycle', 'type' => 'cycle', 'quality' => 'vide']);
        $title->cycles()->attach($cycle->id, ['number' => '1', 'order' => 0]);

        $component = $this->manager(CyclesRelationManager::class, $title)
            ->assertTableActionExists('create')
            ->assertTableActionExists('attach')
            ->assertTableActionExists('detach', record: $cycle)
            ->assertTableActionDoesNotExist('delete', record: $cycle)
            ->mountTableAction('edit', $cycle);

        $names = collect($component->instance()->getMountedTableActionForm()->getFlatComponents(withHidden: true))
            ->filter(fn ($c) => method_exists($c, 'getName') && ! $c instanceof \Filament\Forms\Components\Section)
            ->map->getName()->values()->all();
        $this->assertSame(['number', 'order'], $names);
        $component->assertTableActionDataSet(['number' => '1']);

        $this->manager(CyclesRelationManager::class, $title)
            ->callTableAction('edit', $cycle, data: ['number' => '4', 'order' => 2])
            ->assertHasNoTableActionErrors();
        $this->assertSame('4', $title->cycles()->first()->pivot->number);
    }

    public function test_publications_attach_detach_and_change_position_only(): void
    {
        $title = $this->title();
        $publication = $this->publication();

        $this->manager(PublicationsRelationManager::class, $title)
            ->assertTableActionDoesNotExist('create')
            ->callTableAction('attach', data: ['recordId' => $publication->id, 'order' => 3, 'level' => 1, 'start_page' => '5'])
            ->assertHasNoTableActionErrors()
            ->assertTableActionExists('detach', record: $publication)
            ->assertTableActionExists('view', record: $publication)
            ->assertTableActionDoesNotExist('delete', record: $publication);

        $component = $this->manager(PublicationsRelationManager::class, $title)->mountTableAction('edit', $publication);
        $names = collect($component->instance()->getMountedTableActionForm()->getFlatComponents(withHidden: true))
            ->map->getName()->values()->all();
        $this->assertSame(['order', 'start_page', 'end_page', 'level'], $names);
        $component->assertTableActionDataSet(['order' => 3, 'start_page' => '5']);

        $this->manager(PublicationsRelationManager::class, $title)
            ->callTableAction('edit', $publication, data: ['order' => 4, 'level' => 2, 'start_page' => '7'])
            ->assertHasNoTableActionErrors();
        $this->assertEquals(4, $title->publications()->first()->pivot->order);
        $this->manager(PublicationsRelationManager::class, $title)->mountTableAction('view', $publication)->assertHasNoTableActionErrors();
    }

    public function test_variants_can_be_associated_dissociated_and_viewed_but_not_created_or_edited(): void
    {
        $title = $this->title();
        $variant = $this->title('Wool', ['parent_id' => $title->id, 'variant_type' => 'traduction']);

        $this->manager(VariantsRelationManager::class, $title)
            ->assertTableActionExists('associate')
            ->assertTableActionExists('dissociate', record: $variant)
            ->assertTableActionExists('view', record: $variant)
            ->assertTableActionDoesNotExist('create')
            ->assertTableActionDoesNotExist('edit', record: $variant)
            ->assertTableActionDoesNotExist('delete', record: $variant)
            ->mountTableAction('view', $variant)
            ->assertHasNoTableActionErrors();
    }
}
