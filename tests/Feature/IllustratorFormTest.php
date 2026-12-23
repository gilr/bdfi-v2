<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\IllustratorResource\Pages\CreateIllustrator;
use App\Filament\Resources\IllustratorResource\Pages\ListIllustrators;
use App\Models\Illustrator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Fiches illustrateurs dans Filament (sans colonne "quality" en base) */
class IllustratorFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
    }

    public function test_illustrator_can_be_created_and_listed_with_search(): void
    {
        Livewire::test(CreateIllustrator::class)
            ->fillForm(['name' => 'Moebius'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame(1, Illustrator::where('name', 'Moebius')->count());

        Livewire::test(ListIllustrators::class)
            ->searchTable('Moeb')
            ->assertCanSeeTableRecords(Illustrator::all());
    }
}
