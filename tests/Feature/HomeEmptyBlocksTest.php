<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page d'accueil : les blocs Annonces et Programmes de parution n'existent que s'ils ont un contenu */
class HomeEmptyBlocksTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_blocks_are_not_displayed(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('>Annonces</div>', false)->assertDontSee('>Programmes de parution</div>', false)
            ->assertSee('>Discussions actives forum</div>', false)
            ->assertSee('xl:grid-cols-3', false)->assertDontSee('xl:grid-cols-4', false);
    }

    public function test_blocks_with_content_are_displayed(): void
    {
        Publication::create([
            'status' => 'annonce', 'name' => 'Livre programmé', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => now()->addMonth()->format('Y-m-d'), 'is_genre' => 'oui', 'genre_stat' => 'sf',
            'target_audience' => 'inconnu', 'isbn' => '?', 'is_verified' => false,
        ]);
        $event = Event::create(['name' => 'Festival Test', 'type' => 'festival', 'is_full_scope' => true]);
        EventOccurrence::create(['event_id' => $event->id, 'is_confirmed' => true,
            'start_date' => now()->addDays(10), 'end_date' => now()->addDays(12), 'publication_date' => now()->subDay()]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['>Annonces</div>', 'Festival Test', '>Programmes de parution</div>', 'Livre programmé'], false)
            ->assertSee('xl:grid-cols-4', false)->assertDontSee('xl:grid-cols-3', false);
    }
}
