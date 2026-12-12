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
