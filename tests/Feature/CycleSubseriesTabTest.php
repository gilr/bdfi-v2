<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\CycleResource\Pages\EditCycle;
use App\Filament\Resources\CycleResource\RelationManagers\SubseriesRelationManager;
use App\Models\Cycle;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Onglet "Sous-séries" de la fiche cycle Filament : créer et voir (ni associer, ni dissocier) */
class CycleSubseriesTabTest extends TestCase
{
    use RefreshDatabase;

    private function manager(Cycle $cycle)
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        return Livewire::test(SubseriesRelationManager::class, ['ownerRecord' => $cycle, 'pageClass' => EditCycle::class]);
    }

    private function cycle(string $name = 'Le Cycle', ?int $parentId = null): Cycle
    {
        return Cycle::create(['name' => $name, 'type' => 'cycle', 'quality' => 'vide', 'parent_id' => $parentId]);
    }

    public function test_header_offers_create_but_not_associate(): void
    {
        $this->manager($this->cycle())
            ->assertTableActionExists('create')
            ->assertTableActionDoesNotExist('associate');
    }

    public function test_rows_offer_view_but_not_dissociate(): void
    {
        $parent = $this->cycle();
        $child = $this->cycle('Sous-série', $parent->id);

        $this->manager($parent)
            ->assertTableActionExists('view', record: $child)
            ->assertTableActionDoesNotExist('dissociate', record: $child);
    }

    public function test_creation_form_fixes_the_parent(): void
    {
        $parent = $this->cycle();

        $component = $this->manager($parent)->mountTableAction('create');
        $form = $component->instance()->getMountedTableActionForm();
        $selects = collect($form->getFlatComponents(withHidden: true))
            ->filter(fn ($c) => $c instanceof Select && $c->getName() === 'parent_id');

        $this->assertNotEmpty($selects);
        $selects->each(fn ($s) => $this->assertTrue($s->isDisabled()));
        $component->assertTableActionDataSet(['parent_id' => $parent->id]);
    }

    public function test_a_subseries_created_from_the_tab_has_the_cycle_as_parent(): void
    {
        $parent = $this->cycle();

        $this->manager($parent)
            ->callTableAction('create', data: ['name' => 'Sous-série A', 'type' => 'serie', 'quality' => 'vide'])
            ->assertHasNoTableActionErrors();

        $this->assertSame($parent->id, Cycle::where('name', 'Sous-série A')->firstOrFail()->parent_id);
    }
}
