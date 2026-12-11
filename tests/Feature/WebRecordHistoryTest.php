<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Historique en bas du bloc "Informations fiche" des pages web, selon le rôle */
class WebRecordHistoryTest extends TestCase
{
    use RefreshDatabase;

    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create(['name' => 'Redacteur']));

        $country = Country::create(['name' => 'France', 'nationality' => 'française', 'code' => 'FR', 'internal_order' => 1]);
        $this->author = Author::create(['name' => 'Howey', 'first_name' => 'Hugh', 'country_id' => $country->id,
            'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide']);
        $this->author->update(['birthplace' => 'Monroe']);
        $this->author->update(['private' => 'Note de travail secrète']);
    }

    private function history(UserRole $role): string
    {
        $this->actingAs(User::factory()->role($role)->create());

        return view('front._generic.historique', ['record' => $this->author->fresh()])->render();
    }

    public function test_simple_user_sees_changes_without_names_nor_private_notes(): void
    {
        $html = $this->history(UserRole::USER);

        $this->assertStringContainsString('Historique de la fiche', $html);
        $this->assertStringContainsString('ajout de « Monroe »', $html);
        $this->assertStringContainsString('Création de la fiche', $html);
        $this->assertStringNotContainsString('Redacteur', $html);
        $this->assertStringNotContainsString('secrète', $html);
    }

    public function test_contributor_sees_names_but_not_private_notes(): void
    {
        $html = $this->history(UserRole::PROPONENT);

        $this->assertStringContainsString('Redacteur', $html);
        $this->assertStringContainsString('ajout de « Monroe »', $html);
        $this->assertStringNotContainsString('secrète', $html);
    }

    public function test_guest_and_above_see_names_and_private_notes(): void
    {
        foreach ([UserRole::GUEST, UserRole::ADMIN] as $role) {
            $html = $this->history($role);
            $this->assertStringContainsString('Redacteur', $html);
            $this->assertStringContainsString('Note de travail secr', $html);
        }
    }

    public function test_history_is_limited_to_the_configured_maximum(): void
    {
        config(['revisions.fiche_web_max' => 3]);
        foreach (range(1, 5) as $i) {
            $this->author->update(['birthplace' => "Ville $i"]);
        }

        $html = $this->history(UserRole::USER);

        $this->assertSame(3, substr_count($html, '<tr '));
        $this->assertStringContainsString('(3 dernières modifications)', $html);
        $this->assertStringContainsString('« Ville 5 »', $html);
        $this->assertStringNotContainsString('Création de la fiche', $html);
    }

    public function test_info_block_is_shown_to_every_logged_in_user_but_work_content_to_guests_only(): void
    {
        $url = '/auteurs/' . $this->author->slug;

        $this->actingAs(User::factory()->role(UserRole::USER)->create());
        $this->get($url)->assertOk()
            ->assertSee('Informations fiche')
            ->assertDontSee('Redacteur')               // pas de nom dans l'intro
            ->assertDontSee('Note de travail secrète');

        $this->actingAs(User::factory()->role(UserRole::PROPONENT)->create());
        $this->get($url)->assertOk()
            ->assertSee('mise à jour le ' . $this->author->fresh()->updated_at . ' par Redacteur', false)
            ->assertDontSee('Note de travail secrète');

        auth()->logout();
        $this->get($url)->assertOk()->assertDontSee('Informations fiche');
    }
}
