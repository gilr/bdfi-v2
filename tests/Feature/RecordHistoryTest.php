<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Filament\Resources\AuthorResource\Pages\ViewAuthor;
use App\Filament\Support\RecordHistory;
use App\Livewire\RecordRevisions;
use App\Models\Author;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Historique d'une fiche dans Filament : résumé compact et modifications paginées */
class RecordHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->role(UserRole::SYSADMIN)->create(['name' => 'Gestionnaire']);
        $this->actingAs($this->user);
    }

    public function test_summary_shows_creator_updater_and_deleter_names(): void
    {
        $author = Author::create(['name' => 'Test']);
        $summary = (string) RecordHistory::summary($author->fresh());

        $this->assertStringContainsString('Créée par <strong>Gestionnaire</strong> le', $summary);
        $this->assertStringContainsString('Mise à jour par <strong>Gestionnaire</strong> le', $summary);
        $this->assertStringNotContainsString('Supprimée', $summary);

        $author->delete();
        $summary = (string) RecordHistory::summary(Author::withTrashed()->find($author->id));
        $this->assertStringContainsString('Supprimée par <strong>Gestionnaire</strong> le', $summary);
    }

    public function test_summary_survives_an_unknown_user(): void
    {
        $author = Author::create(['name' => 'Test']);
        Author::withoutEvents(fn () => $author->forceFill(['created_by' => 9999])->saveQuietly());

        $this->assertStringContainsString('utilisateur n° 9999', (string) RecordHistory::summary($author->fresh()));
    }

    public function test_revisions_are_paginated_by_ten(): void
    {
        $author = Author::create(['name' => 'Test', 'information' => 'v0']);
        foreach (range(1, 11) as $i) {
            $author->update(['information' => "v$i"]);
        }
        // 1 création + 11 modifications

        Livewire::test(RecordRevisions::class, ['record' => $author])
            ->assertSee('Modifications enregistrées (12)')
            ->assertSee('« v10 » → « v11 »')
            ->assertDontSee('Création de la fiche')
            ->call('gotoPage', 2, 'historique')
            ->assertSee('Création de la fiche')
            ->assertSee('« v0 » → « v1 »')
            ->assertDontSee('« v10 » → « v11 »');
    }

    public function test_record_without_revisions(): void
    {
        $author = Author::withoutEvents(fn () => Author::create(['name' => 'Test']));

        Livewire::test(RecordRevisions::class, ['record' => $author])
            ->assertSee('Aucune modification enregistrée.');
    }

    public function test_history_is_on_the_view_page_only(): void
    {
        $author = Author::create(['name' => 'Test']);

        Livewire::test(ViewAuthor::class, ['record' => $author->getRouteKey()])
            ->assertOk()
            ->assertSee('Historique de la fiche / donnée')
            ->assertSee('Créée par');

        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->assertOk()
            ->assertDontSee('Historique de la fiche / donnée');
    }
}
