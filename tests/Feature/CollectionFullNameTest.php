<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Publisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Noms complets d'une collection : avec 0, 1, 2 ou 3 éditeurs (la collection sans éditeur existe) */
class CollectionFullNameTest extends TestCase
{
    use RefreshDatabase;

    private function collection(array $publishers = []): Collection
    {
        $ids = [];
        foreach ($publishers as $i => $name) {
            $ids[['publisher_id', 'publisher2_id', 'publisher3_id'][$i]] = Publisher::create(['name' => $name, 'year_start' => 2000, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide'])->id;
        }

        return Collection::create($ids + ['name' => 'Thriller', 'shortname' => 'Thr.', 'year_start' => 1990,
            'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide'])->fresh();
    }

    public function test_full_names_without_publisher(): void
    {
        $c = $this->collection();

        $this->assertSame('Thriller (sans éditeur)', $c->fullName);
        $this->assertSame('Thr. (sans éditeur)', $c->fullShortName);
    }

    public function test_full_names_with_one_two_or_three_publishers(): void
    {
        $this->assertSame('Thriller (Fleuve)', $this->collection(['Fleuve'])->fullName);
        $this->assertSame('Thriller (Fleuve et Denoël)', $this->collection(['Fleuve', 'Denoël'])->fullName);
        $this->assertSame('Thr. (Fleuve, Denoël et Albin)', $this->collection(['Fleuve', 'Denoël', 'Albin'])->fullShortName);
    }

    public function test_publisher_is_added_only_to_collections_with_the_same_name(): void
    {
        $all = $this->collection(['Fleuve', 'Denoël']);
        $one = $this->collection(['Albin']);
        $none = $this->collection();
        $other = $this->collection(['Pocket']);
        $other->update(['name' => 'Polar']);
        $list = collect([$all, $one, $none, $other]);

        $this->assertSame(['Thriller (tous éditeurs)', 'Thriller (Albin)', 'Thriller', 'Polar'],
            $list->map(fn ($c) => $c->nameAmong($list))->all());
        $this->assertSame('Thriller', $one->nameAmong([$one, $other]));

        // Page publication : une ligne par collection, noms distincts
        $publication = \App\Models\Publication::create([
            'status' => 'paru', 'name' => 'Deux ensembles', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2024-01-01', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
        $publication->collections()->attach([$all->id => ['order' => 1], $one->id => ['order' => 1]]);
        $this->get('/publications/deux-ensembles')->assertOk()
            ->assertSeeInOrder(['>Collections :</div>', 'Thriller (tous éditeurs) </a>', 'Thriller (Albin) </a>'], false);
    }
}
