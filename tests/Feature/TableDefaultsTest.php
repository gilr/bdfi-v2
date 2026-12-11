<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\AuthorResource\Pages\ListAuthors;
use App\Models\Author;
use App\Models\User;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Réglages communs des tables Filament : mémorisation des filtres / recherches, icône des fiches supprimées */
class TableDefaultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
    }

    public function test_trashed_record_gets_a_trash_icon_after_its_name(): void
    {
        $active = Author::create(['name' => 'Actif']);
        $trashed = Author::create(['name' => 'Supprimé']);
        $trashed->delete();

        $table = Livewire::test(ListAuthors::class)
            ->filterTable(TrashedFilter::class, true)
            ->instance()->getTable();

        $name = $table->getColumn('name');
        $this->assertSame('heroicon-m-trash', $name->record($trashed)->getIcon($trashed->name));
        $this->assertSame('danger', $name->record($trashed)->getIconColor($trashed->name));
        $this->assertSame(IconPosition::After, $name->record($trashed)->getIconPosition());

        $this->assertNull($name->record($active)->getIcon($active->name));
        // Autres colonnes de la ligne supprimée : pas d'icône
        $this->assertNull($table->getColumn('first_name')?->record($trashed)->getIcon(null));
    }

    public function test_search_and_filters_are_kept_when_coming_back_to_the_list(): void
    {
        Livewire::test(ListAuthors::class)
            ->searchTable('Asimov')
            ->filterTable(TrashedFilter::class, false);

        // Nouvelle visite de la liste (retour depuis voir / modifier), même session
        $page = Livewire::test(ListAuthors::class)->instance();

        $this->assertSame('Asimov', $page->tableSearch);
        // "Uniquement les supprimés" : false, relu de la session sous la forme 0
        $value = $page->getTableFilterState(TrashedFilter::class)['value'];
        $this->assertTrue($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_BOOLEAN));
    }
}
