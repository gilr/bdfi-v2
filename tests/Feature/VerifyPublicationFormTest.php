<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\PublicationSearchAndVerify;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Formulaire "vérifier une publication" : c'est une vraie vérification, "vérifié" est toujours coché et non modifiable */
class VerifyPublicationFormTest extends TestCase
{
    use RefreshDatabase;

    private function publication(array $extra = []): Publication
    {
        return Publication::create($extra + [
            'status' => 'paru', 'name' => 'Silo', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_verified_is_checked_by_default_and_the_publication_becomes_verified_on_save(): void
    {
        $user = User::factory()->role(UserRole::MEMBER)->create(['name' => 'Gilles']);
        $this->actingAs($user);
        $publication = $this->publication();

        Livewire::test(PublicationSearchAndVerify::class)
            ->assertSet('is_verified', true)
            ->call('selectPublication', $publication->id)
            ->assertSet('is_verified', true)
            ->assertSet('verified_by', 'Gilles')
            ->call('save')
            ->assertHasNoErrors();

        $publication->refresh();
        $this->assertTrue((bool) $publication->is_verified);
        $this->assertSame('Gilles', $publication->verified_by);
    }

    public function test_the_value_cannot_be_unchecked_even_if_forced_from_the_browser(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create(['name' => 'Gilles']));
        $publication = $this->publication(['verified_by' => 'Alice']);

        Livewire::test(PublicationSearchAndVerify::class)
            ->call('selectPublication', $publication->id)
            ->assertSet('verified_by', 'Alice')
            ->set('is_verified', false)
            ->assertSet('is_verified', true)
            ->call('save');

        $this->assertTrue((bool) $publication->fresh()->is_verified);
        $this->assertSame('Alice', $publication->fresh()->verified_by);
    }

    public function test_the_checkbox_is_displayed_checked_and_disabled(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $publication = $this->publication();

        Livewire::test(PublicationSearchAndVerify::class)
            ->call('selectPublication', $publication->id)
            ->assertSeeHtml('<input type="checkbox" class="rounded-sm" checked disabled> Vérifié');
    }
}
