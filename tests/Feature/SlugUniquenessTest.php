<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Les slugs servent aux URL : ils restent uniques, fiches supprimées comprises */
class SlugUniquenessTest extends TestCase
{
    use RefreshDatabase;

    private function publication(string $name): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_recreated_record_does_not_reuse_the_slug_of_a_deleted_one(): void
    {
        $old = Event::create(['name' => 'Migennes Collector', 'type' => 'salon', 'is_full_scope' => false, 'is_confirmed' => true]);
        $old->delete();

        $new = Event::create(['name' => 'Migennes Collector', 'type' => 'salon', 'is_full_scope' => false, 'is_confirmed' => true]);

        $this->assertSame('migennes-collector', $old->slug);
        $this->assertNotSame($old->slug, $new->slug);
    }

    public function test_publication_clone_gets_its_own_slug(): void
    {
        $original = $this->publication('Les Poisons de Katharz');

        // Même duplication que l'action "Dupliquer" de la fiche publication (ViewPublication)
        $clone = $original->replicate(['name', 'slug']);
        $clone->name = 'CLONE:' . $original->name;
        $clone->save();

        $this->assertSame('les-poisons-de-katharz', $original->slug);
        $this->assertSame('clone-les-poisons-de-katharz', $clone->slug);
    }
}
