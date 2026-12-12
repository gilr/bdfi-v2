<?php

namespace Tests\Feature;

use App\Enums\BiblioCollectionStatus;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Statut des collections suivies dans la bibliothèque personnelle (enum BiblioCollectionStatus) */
class BiblioCollectionStatusTest extends TestCase
{
    use RefreshDatabase;

    private function collection(string $name): Collection
    {
        return Collection::create(['name' => $name, 'shortname' => $name, 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'is_in_v2beta' => false]);
    }

    private function pivotStatus(User $user, Collection $collection): ?string
    {
        return DB::table('user_collection')->where('user_id', $user->id)->where('collection_id', $collection->id)->value('status');
    }

    private function publication(string $name, string $status = 'paru'): \App\Models\Publication
    {
        return \App\Models\Publication::create([
            'status' => $status, 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_followed_collections_come_with_total_and_owned_counts(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $collection = $this->collection('Anticipation');
        $pubs = [];
        foreach (['A', 'B', 'C'] as $i => $name) {
            $pubs[$name] = $this->publication($name);
            $collection->publications()->attach($pubs[$name]->id, ['order' => $i + 1]);
        }
        $announced = $this->publication('Annoncé', 'annonce');   // non paru : hors du total, comme sur la fiche
        $collection->publications()->attach($announced->id, ['order' => 4]);

        DB::table('user_collection')->insert(['user_id' => $user->id, 'collection_id' => $collection->id,
            'status' => BiblioCollectionStatus::EN_COURS->value]);
        DB::table('user_publication')->insert([
            ['user_id' => $user->id, 'publication_id' => $pubs['A']->id, 'status' => 'possede'],
            ['user_id' => $user->id, 'publication_id' => $pubs['B']->id, 'status' => 'abime'],
            ['user_id' => $other->id, 'publication_id' => $pubs['C']->id, 'status' => 'possede'],   // autre lecteur
        ]);

        $followed = $user->biblioCollections(BiblioCollectionStatus::EN_COURS);
        $this->assertCount(1, $followed);
        $this->assertSame(3, (int) $followed[0]->publications_count);
        $this->assertSame(2, (int) $followed[0]->owned_count);
        $this->assertSame($user->countOwnedInCollection($collection), (int) $followed[0]->owned_count);
        $this->assertCount(0, $user->biblioCollections(BiblioCollectionStatus::TERMINEE));
    }

    public function test_followed_collection_starts_in_progress_and_status_change_is_validated(): void
    {
        $user = User::factory()->create();
        $collection = $this->collection('Anticipation');
        $this->actingAs($user);

        $this->post('/user/ajouter-collection', ['col' => $collection->id]);
        $this->assertSame(BiblioCollectionStatus::EN_COURS->value, $this->pivotStatus($user, $collection));
        $this->assertSame([$collection->id], $user->collections_en_cours()->pluck('collections.id')->all());

        $this->post('/user/modifier-collection', ['col' => $collection->id, 'col_status' => 'en_pause']);
        $this->assertSame(BiblioCollectionStatus::EN_PAUSE->value, $this->pivotStatus($user, $collection));
        $this->assertSame([$collection->id], $user->collections_en_pause()->pluck('collections.id')->all());
        $this->assertCount(0, $user->collections_en_cours()->get());

        // Statut hors liste : ignoré, l'ancien est conservé
        $this->post('/user/modifier-collection', ['col' => $collection->id, 'col_status' => 'n_importe_quoi']);
        $this->assertSame(BiblioCollectionStatus::EN_PAUSE->value, $this->pivotStatus($user, $collection));
    }
}
