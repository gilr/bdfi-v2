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

        // Ni le format ni le support ne sont ajoutés au nom
        $c->update(['format' => 'gf', 'support' => 'numerique']);
        $this->assertSame('Thriller (sans éditeur)', $c->fresh()->fullName);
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

    public function test_navigation_only_for_top_level_collections(): void
    {
        $top = $this->collection(['Fleuve']);
        $sub = $this->collection(['Albin']);
        $sub->update(['name' => 'Cauchemar', 'type' => 'ensemble', 'parent_id' => $top->id]);
        foreach (['Un', 'Deux', 'Trois'] as $i => $name) {
            $publications[$i] = \App\Models\Publication::create([
                'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
                'approximate_parution' => '2024-01-01', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
                'isbn' => '?', 'is_verified' => false,
            ]);
        }
        // Collection : Un, Deux ; ensemble : Trois, Deux (numéro 7)
        $publications[0]->collections()->attach([$top->id => ['order' => 1]]);
        $publications[1]->collections()->attach([$sub->id => ['order' => 2, 'number' => '7'], $top->id => ['order' => 2, 'number' => null]]);
        $publications[2]->collections()->attach([$sub->id => ['order' => 1]]);

        $navigatesInTopOnly = function (string $html) {
            $this->assertSame(1, substr_count($html, '<a data-nav="prev"'));
            $this->assertMatchesRegularExpression('~<a data-nav="prev"[^>]*href=\'/publications/un\'~', $html);
            $this->assertStringNotContainsString('/publications/trois', $html);
        };

        // Ensemble : pas affiché, la collection est présentée comme si elle était seule
        $html = $this->get('/publications/deux')->assertOk()->assertDontSee('Cauchemar')
            ->assertDontSee('>Collections :</div>', false)->assertSee('Thriller </a>', false)->getContent();
        $navigatesInTopOnly($html);
        $this->get('/publications/trois')->assertOk()->assertDontSee('Cauchemar')->assertDontSee('<a data-nav=', false);

        // Sous-collection : nommée et numérotée, sans boutons ; ceux de la collection pointent bien vers la sienne
        $sub->update(['type' => 'collection']);
        $html = $this->get('/publications/deux')->assertOk()->assertSee('>Collections :</div>', false)
            ->assertSee('Cauchemar </a>', false)->assertSee('n° 7')->getContent();
        $navigatesInTopOnly($html);

        // Seulement dans la sous-collection : la navigation reste
        $this->assertStringContainsString('<a data-nav="next"', $this->get('/publications/trois')->assertOk()->getContent());

        // Les autres types (revue...) sont affichés
        $sub->update(['type' => 'revue']);
        $this->get('/publications/deux')->assertOk()->assertSee('Cauchemar </a>', false);
    }

    public function test_subcollections_label_depends_on_their_number_and_types(): void
    {
        $parent = $this->collection(['Fleuve']);
        $add = function (string $type) use ($parent) {
            $sub = $this->collection();
            $sub->update(['type' => $type, 'parent_id' => $parent->id]);

            return $sub;
        };
        // Même libellé sur la page de la collection et sur celles de ses sous-collections
        $expect = function (string $label, Collection $sub) use ($parent) {
            $this->get("/collections/{$parent->slug}")->assertOk()->assertSee("<span class='font-semibold'>$label :</span>", false);
            $this->assertMatchesRegularExpression("~>\s*$label :\s*</div>~", $this->get("/collections/{$sub->slug}")->assertOk()->getContent());
        };

        $first = $add('collection');
        $expect('Sous-collection', $first);
        $second = $add('collection');
        $expect('Sous-collections', $first);
        $first->update(['type' => 'ensemble']);
        $expect('Sous-collections, ensembles', $first);
        $second->update(['type' => 'ensemble']);
        $expect('Sous-ensembles', $first);
        $second->delete();
        $expect('Sous-ensemble', $first);
        $first->update(['type' => 'revue']);
        $expect('Sous-collections, ensembles', $first);
    }

    public function test_series_without_number_on_publication_and_collection_pages(): void
    {
        $collection = $this->collection(['Albin']);
        $cycle = \App\Models\Cycle::create(['name' => 'Percy', 'type' => 'serie', 'quality' => 'vide']);
        $title = \App\Models\Title::create(['name' => 'Texte', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        $title->cycles()->attach($cycle->id, ['order' => 0]);
        foreach (['Sans' => null, 'Avec' => '1/3'] as $name => $number) {
            $publication = \App\Models\Publication::create([
                'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
                'approximate_parution' => '2024-01-01', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
                'isbn' => '?', 'is_verified' => false, 'cycle' => 'Percy', 'cyclenum' => $number,
            ]);
            $publication->titles()->attach($title->id, ['order' => 1]);
            $publication->collections()->attach($collection->id, ['order' => $number ? 2 : 1]);
        }

        $this->get('/publications/sans')->assertOk()->assertSee('Percy</a>', false)->assertDontSee('Percy</a> -', false);
        $this->get('/publications/avec')->assertOk()->assertSee('Percy</a> - 1 à 3', false);
        $this->view('front.collections._mix', ['results' => $collection->fresh()])
            ->assertSee('Percy</a>)', false)->assertSee('Percy</a> - 1 à 3)', false);
    }

    public function test_badly_ordered_report_ignores_deleted_publications(): void
    {
        $collection = $this->collection(['Albin']);
        $publications = [];
        foreach ([1, 2, 2, 0] as $i => $order) {
            $publications[$i] = \App\Models\Publication::create([
                'status' => 'paru', 'name' => "Livre $i", 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
                'approximate_parution' => '2024-01-01', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
                'isbn' => '?', 'is_verified' => false,
            ]);
            $publications[$i]->collections()->attach($collection->id, ['order' => $order]);
        }

        $row = \App\Bdfi\Reports\CollectionsBadlyOrdered::list()->sole();
        $this->assertEquals([$collection->id, 4, 3, 1], [$row->collection_id, $row->total, $row->distinct_orders, $row->zero_orders]);

        $publications[2]->delete();
        $this->assertSame(1, \App\Bdfi\Reports\CollectionsBadlyOrdered::count());
        $publications[3]->delete();
        $this->assertSame(0, \App\Bdfi\Reports\CollectionsBadlyOrdered::count());
    }

    public function test_out_of_genre_publications_are_marked_on_the_collection_page(): void
    {
        $collection = $this->collection(['Albin']);
        foreach (['oui', 'partiel', 'non', 'inconnu'] as $order => $genre) {
            \App\Models\Publication::create([
                'status' => 'paru', 'name' => "Livre $genre", 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
                'approximate_parution' => '2024-01-01', 'is_genre' => $genre, 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
                'isbn' => '?', 'is_verified' => false,
            ])->collections()->attach($collection->id, ['order' => $order]);
        }

        $html = $this->get("/collections/{$collection->slug}")->assertOk()->assertSeeInOrder(
            ['Livre oui', 'Livre partiel', 'Livre non', '(Hors genres référencés)', 'Livre inconnu', '(Genre à confirmer)'])->getContent();
        $this->assertSame(1, substr_count($html, '(Hors genres référencés)'));
        $this->assertSame(1, substr_count($html, '(Genre à confirmer)'));
    }
}
