<?php

namespace Tests\Feature;

use App\Bdfi\Reports\CollectionYearErrors;
use App\Enums\UserRole;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapport des collections dont les années de création ou de fin contredisent les publications rattachées */
class CollectionYearErrorsTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, string> $publications nom => date de parution */
    private function collection(string $name, int $start, ?int $end, array $publications = [], string $status = 'paru'): Collection
    {
        $collection = Collection::create(['name' => $name, 'shortname' => $name, 'year_start' => $start, 'year_end' => $end,
            'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);

        $order = 0;
        foreach ($publications as $title => $date) {
            $publication = Publication::create([
                'status' => $status, 'name' => $title, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
                'approximate_parution' => $date, 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
                'isbn' => '?', 'is_verified' => false,
            ]);
            $collection->allPublications()->attach($publication->id, ['order' => ++$order]);
        }

        return $collection;
    }

    public function test_publications_outside_the_years_are_reported(): void
    {
        $this->collection('Trop tard', 1967, 1973, ['Avant' => '1966-00-00', 'Dedans' => '1970-05-00']);
        $this->collection('Trop tôt', 1948, 1951, ['Dedans aussi' => '1948-T2-00', 'Après' => '1958-00-00', 'Encore après' => '1961-00-00']);
        $this->collection('Inversée', 2010, 2005);

        $rows = CollectionYearErrors::list()->keyBy(fn ($r) => $r->collection->name);

        $this->assertCount(3, $rows);
        $this->assertSame(['Avant'], $rows['Trop tard']->early->pluck('name')->all());
        $this->assertCount(0, $rows['Trop tard']->late);
        $this->assertSame(['Après', 'Encore après'], $rows['Trop tôt']->late->pluck('name')->all());
        $this->assertTrue($rows['Inversée']->reversed);
    }

    public function test_consistent_unknown_or_unpublished_cases_are_not_reported(): void
    {
        $this->collection('Exacte', 1990, 1995, ['Un' => '1990-01-00', 'Deux' => '1995-12-00']);
        $this->collection('Années inconnues', 0, null, ['Trois' => '1980-00-00']);
        $this->collection('Encore active', 1990, null, ['Quatre' => '2025-00-00']);
        $this->collection('Date incertaine', 1995, 1999, ['Cinq' => '198?-00-00', 'Six' => '0000-00-00']);
        $this->collection('Abandon', 1990, 1995, ['Sept' => '1998-00-00'], 'abandon');
        $detached = $this->collection('Détachée', 1990, 1995, ['Huit' => '1998-00-00']);
        $detached->allPublications()->updateExistingPivot($detached->allPublications()->first()->id, ['deleted_at' => now()]);

        $this->assertSame(0, CollectionYearErrors::count());
    }

    public function test_report_page_shows_the_correction_link_from_guest_role_only(): void
    {
        $collection = $this->collection('Trop tard', 1967, 1973, ['Avant' => '1966-00-00']);

        $this->actingAs(User::factory()->role(UserRole::PROPONENT)->create())
            ->get('/admin/rapports/collections-annees')->assertOk()
            ->assertSee('Trop tard')->assertSee('1966-00-00')->assertDontSee("/filament/collections/{$collection->id}");

        $this->actingAs(User::factory()->role(UserRole::GUEST)->create())
            ->get('/admin/rapports')->assertOk()->assertSee('rapports/collections-annees');
        $this->get('/admin/rapports/collections-annees')->assertSee("/filament/collections/{$collection->id}");
    }
}
