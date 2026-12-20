<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Controllers\AdminHistoryController;
use App\Models\Publication;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Historique de la base en zone admin (/admin/historique-base) */
class AdminHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function publication(string $name = 'Recueil'): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_private_fields_and_authors_are_shown_to_members_and_above_only(): void
    {
        $member = User::factory()->role(UserRole::MEMBER)->create(['name' => 'Bibliographe Martin']);
        $this->actingAs($member);
        $this->publication()->update(['private' => 'Note de travail']);

        $this->get('/admin/historique-base')->assertOk()
            ->assertSee('Note de travail')->assertSee('Bibliographe Martin');

        foreach ([UserRole::PROPONENT, UserRole::GUEST] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get('/admin/historique-base')->assertOk()
                ->assertSee('Recueil')
                ->assertDontSee('Note de travail')->assertDontSee('Bibliographe Martin');
        }
    }

    public function test_simple_users_and_visitors_are_refused(): void
    {
        $this->get('/admin/historique-base')->assertRedirect();

        $this->actingAs(User::factory()->role(UserRole::USER)->create());
        $this->get('/admin/historique-base')->assertRedirect('/');
    }

    public function test_history_is_paginated_and_filtered_by_record_type(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $publication = $this->publication('Premier');
        for ($i = 1; $i <= AdminHistoryController::PAR_PAGE; $i++) {
            $publication->update(['name' => "Titre $i"]);
        }

        $this->get('/admin/historique-base')->assertOk()
            ->assertSee('Titre ' . AdminHistoryController::PAR_PAGE)
            ->assertSee('page=2');
        $this->get('/admin/historique-base?page=2')->assertOk()->assertSee('Titre ' . AdminHistoryController::PAR_PAGE)->assertDontSee('Aucune modification.');

        $this->get('/admin/historique-base?type=' . urlencode(Publisher::class))->assertOk()
            ->assertSee('Aucune modification.');
    }
}
