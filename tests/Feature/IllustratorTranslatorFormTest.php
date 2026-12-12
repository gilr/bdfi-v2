<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\IllustratorResource\Pages\CreateIllustrator;
use App\Filament\Resources\IllustratorResource\Pages\ListIllustrators;
use App\Filament\Resources\TranslatorResource\Pages\CreateTranslator;
use App\Filament\Resources\TranslatorResource\Pages\EditTranslator;
use App\Filament\Resources\TranslatorResource\Pages\ListTranslators;
use App\Models\Illustrator;
use App\Models\Translator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Fiches illustrateurs et traducteurs dans Filament (sans colonne "quality" en base) */
class IllustratorTranslatorFormTest extends TestCase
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

    public function test_translator_can_be_created_edited_and_listed_with_search(): void
    {
        Livewire::test(CreateTranslator::class)
            ->fillForm(['name' => 'Baudelaire'])
            ->call('create')
            ->assertHasNoFormErrors();
        $translator = Translator::where('name', 'Baudelaire')->firstOrFail();

        Livewire::test(EditTranslator::class, ['record' => $translator->getRouteKey()])
            ->fillForm(['name' => 'Baudelaire Charles'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Baudelaire Charles', $translator->fresh()->name);

        Livewire::test(ListTranslators::class)
            ->searchTable('Baud')
            ->assertCanSeeTableRecords(Translator::all());
    }
}
