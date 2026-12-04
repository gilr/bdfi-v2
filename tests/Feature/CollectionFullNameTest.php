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
}
