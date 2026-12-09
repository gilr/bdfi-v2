<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\CycleResource\Pages\EditCycle;
use App\Filament\Resources\CycleResource\RelationManagers\TitlesRelationManager;
use App\Models\Cycle;
use App\Models\Title;
use App\Models\User;
use Filament\Forms\Components\Field;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglet "Oeuvres" de la fiche cycle Filament : voir, attacher, détacher, modifier numéros */
class CycleTitlesTabTest extends TestCase
{
    use RefreshDatabase;

    private function manager(Cycle $cycle)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test(TitlesRelationManager::class, ['ownerRecord' => $cycle, 'pageClass' => EditCycle::class]);
    }

    private function title(string $name): Title
    {
        return Title::create(['name' => $name, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
    }

    public function test_titles_can_be_attached_with_number_and_order_viewed_and_detached(): void
    {
        $cycle = Cycle::create(['name' => 'Le Cycle', 'type' => 'cycle', 'quality' => 'vide']);
        for ($i = 0; $i < 5; $i++) {
            $this->title("Autre {$i}");
        }
        $title = $this->title('Silo');

        $component = $this->manager($cycle)->mountTableAction('attach');
        $names = collect($component->instance()->getMountedTableActionForm()->getFlatComponents(withHidden: true))
            ->filter(fn ($c) => $c instanceof Field)->map->getName()->values()->all();
        $this->assertSame(['recordId', 'number', 'order'], $names);

        $this->manager($cycle)
            ->assertTableActionDoesNotExist('create')
            ->callTableAction('attach', data: ['recordId' => $title->id, 'number' => '2', 'order' => 5])
            ->assertHasNoTableActionErrors()
            ->assertTableActionExists('view', record: $title)
            ->assertTableActionExists('detach', record: $title)
            ->assertTableActionDoesNotExist('delete', record: $title);

        $linked = $cycle->titles()->first();
        $this->assertSame($title->id, $linked->id);
        $this->assertSame('2', $linked->pivot->number);

        $this->manager($cycle)->mountTableAction('view', $title)->assertHasNoTableActionErrors();
    }

    public function test_number_and_order_can_be_changed_from_the_row(): void
    {
        $cycle = Cycle::create(['name' => 'Le Cycle', 'type' => 'cycle', 'quality' => 'vide']);
        $title = $this->title('Silo');
        $cycle->titles()->attach($title->id, ['number' => '1', 'order' => 0]);

        $component = $this->manager($cycle)->mountTableAction('edit', $title);
        $names = collect($component->instance()->getMountedTableActionForm()->getFlatComponents(withHidden: true))
            ->filter(fn ($c) => $c instanceof Field)->map->getName()->values()->all();
        $this->assertSame(['number', 'order'], $names);
        $component->assertTableActionDataSet(['number' => '1']);

        $this->manager($cycle)
            ->callTableAction('edit', $title, data: ['number' => '3', 'order' => 4])
            ->assertHasNoTableActionErrors();
        $pivot = $cycle->titles()->first()->pivot;
        $this->assertSame('3', $pivot->number);
        $this->assertEquals(4, $pivot->order);
    }
}
