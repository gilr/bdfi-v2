<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\Publisher;
use App\Models\Reprint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fiche d'un retirage : couverture agrandie avec le zoom commun (front.partials.zoom-scripts) */
class ReprintPageTest extends TestCase
{
    use RefreshDatabase;

    private function reprint(string $name, ?string $cover): Reprint
    {
        $publisher = Publisher::firstOrCreate(['name' => 'Editeur'], ['type' => 'editeur', 'year_start' => 1980, 'quality' => 'vide']);
        $collection = Collection::firstOrCreate(['name' => 'Collection'], ['shortname' => 'Collection', 'publisher_id' => $publisher->id, 'type' => 'collection', 'year_start' => 1980,
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);
        $publication = Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '1990-01-01', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false, 'cover_front' => $cover,
        ]);
        $publication->collections()->attach($collection->id, ['order' => 1]);

        return Reprint::create(['publication_id' => $publication->id, 'approximate_parution' => '1995-05-12', 'ai' => '1995-05-12', 'is_verified' => false]);
    }

    public function test_cover_uses_the_common_zoom_and_is_absent_without_file(): void
    {
        $this->actingAs(User::factory()->role(UserRole::GUEST)->create());

        $this->get('/retirages/' . $this->reprint('Avec', 'couv_test')->slug)->assertOk()
            ->assertSee('couv_test.jpg', false)->assertSee('cursor-zoom border', false)
            ->assertSee('onclick="openZoomedImage(', false)->assertSee('function openZoomedImage', false);

        $this->get('/retirages/' . $this->reprint('Sans', null)->slug)->assertOk()
            ->assertDontSee('onclick="openZoomedImage(', false);
    }
}
