<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\ArticleResource\Pages\ListArticles;
use App\Filament\Resources\AuthorResource\Pages\ListAuthors;
use App\Models\Article;
use App\Models\User;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Actions de groupe sur la corbeille :
 * - "Supprimer définitivement" et "Restaurer" seulement avec le filtre "uniquement les supprimés"
 * - toutes les actions de groupe (suppression, restauration, suppression définitive) : sysadmin seulement
 */
class BulkTrashActionsTest extends TestCase
{
    use RefreshDatabase;

    private function list(UserRole $role, ?bool $trashed = null, string $page = ListArticles::class)
    {
        $this->actingAs(User::factory()->role($role)->create());
        $page = Livewire::test($page);

        // TrashedFilter : null = sans les supprimés (défaut), true = avec, false = uniquement les supprimés
        // (filtres mémorisés en session : remis à zéro pour ne pas hériter de l'appel précédent)
        return $trashed === null ? $page->resetTableFilters() : $page->filterTable(TrashedFilter::class, $trashed);
    }

    public function test_trash_actions_only_with_only_trashed_filter(): void
    {
        $this->list(UserRole::SYSADMIN)
            ->assertTableBulkActionHidden(ForceDeleteBulkAction::class)
            ->assertTableBulkActionHidden(RestoreBulkAction::class);

        $this->list(UserRole::SYSADMIN, true)
            ->assertTableBulkActionHidden(ForceDeleteBulkAction::class)
            ->assertTableBulkActionHidden(RestoreBulkAction::class);

        $this->list(UserRole::SYSADMIN, false)
            ->assertTableBulkActionVisible(ForceDeleteBulkAction::class)
            ->assertTableBulkActionVisible(RestoreBulkAction::class);
    }

    public function test_bulk_force_delete_is_for_sysadmin_only(): void
    {
        foreach ([UserRole::GUEST, UserRole::MEMBER, UserRole::ADMIN] as $role) {
            $this->list($role, false)->assertTableBulkActionHidden(ForceDeleteBulkAction::class);
        }
    }

    public function test_bulk_force_delete_still_deletes(): void
    {
        $articles = collect([1, 2])->map(fn ($i) => Article::create(['item_type' => \App\Models\Author::class, 'item_id' => \App\Models\Author::create(['name' => "Auteur $i"])->id, 'content' => "Texte $i"]));
        $articles->each->delete();

        $this->list(UserRole::SYSADMIN, false)
            ->callTableBulkAction(ForceDeleteBulkAction::class, $articles)
            ->assertNotified();

        $this->assertSame(0, Article::withTrashed()->count());
    }

    public function test_bulk_restore_and_delete_are_for_sysadmin_only(): void
    {
        foreach ([UserRole::GUEST, UserRole::MEMBER, UserRole::ADMIN] as $role) {
            $this->list($role, false)->assertTableBulkActionHidden(RestoreBulkAction::class);
            $this->list($role)->assertTableBulkActionHidden(DeleteBulkAction::class);
        }

        $this->list(UserRole::SYSADMIN, false)->assertTableBulkActionVisible(RestoreBulkAction::class);
        $this->list(UserRole::SYSADMIN)->assertTableBulkActionVisible(DeleteBulkAction::class);
    }

    public function test_author_table_offers_trash_actions_to_sysadmin(): void
    {
        $this->list(UserRole::SYSADMIN, false, ListAuthors::class)
            ->assertTableBulkActionVisible(ForceDeleteBulkAction::class)
            ->assertTableBulkActionVisible(RestoreBulkAction::class);

        $this->list(UserRole::ADMIN, false, ListAuthors::class)
            ->assertTableBulkActionHidden(ForceDeleteBulkAction::class)
            ->assertTableBulkActionHidden(RestoreBulkAction::class);
    }
}
