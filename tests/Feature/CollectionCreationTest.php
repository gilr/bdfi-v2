<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\CollectionNameCheck;
use App\Livewire\EntityPicker;
use App\Models\Collection;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Ajout rapide de collection : doublons selon l'éditeur choisi */
class CollectionCreationTest extends TestCase
{
    use RefreshDatabase;

    private function publisher(string $name): Publisher
    {
        return Publisher::create(['name' => $name, 'year_start' => 2000, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
    }

    private function collection(string $name, ?Publisher $publisher): Collection
    {
        return Collection::create([
            'name' => $name, 'shortname' => $name, 'year_start' => 2000, 'type' => 'collection', 'support' => 'papier',
            'periodicity' => 'n-a', 'is_in_v2beta' => false, 'quality' => 'vide', 'publisher_id' => $publisher?->id,
        ]);
    }

    private function data(array $overrides = []): array
    {
        return $overrides + ['name' => 'Imaginaire', 'year_start' => 2020, 'type' => 'collection', 'support' => 'papier', 'periodicity' => 'n-a'];
    }

    public function test_similar_names_are_listed_for_the_chosen_publisher_only(): void
    {
        $a = $this->publisher('Éditeur A');
        $b = $this->publisher('Éditeur B');
        $this->collection('Imaginaire', $a);
        $this->collection('Imaginaire poche', $a);
        $this->collection('Imaginaire', $b);
        $this->collection('Imaginaire sans éditeur', null);

        $c = Livewire::test(CollectionNameCheck::class)
            ->call('publisherChanged', 'publisher', $a->id, '')
            ->set('value', 'Imaginaire');

        $this->assertCount(2, $c->get('similar'), 'seulement celles de A');
        $c->assertSet('exact', true);

        // Autre éditeur sans collection de ce nom exact : pas de confirmation demandée
        $c->call('publisherChanged', 'publisher', $b->id, '')->assertSet('exact', true);
        $c->call('publisherChanged', 'publisher', $this->publisher('Éditeur C')->id, '')
            ->assertSet('similar', [])->assertSet('exact', false);

        // Sans éditeur : seulement les collections sans éditeur
        $c->call('publisherChanged', 'publisher', null, '')->assertSet('exact', false);
        $this->assertCount(1, $c->get('similar'));

        // Éditeur à créer : rien à comparer
        $c->call('publisherChanged', 'publisher', null, 'Nouvel éditeur')->assertSet('similar', [])->assertSet('exact', false);
    }

    public function test_picker_announces_its_selection(): void
    {
        $a = $this->publisher('Éditeur A');

        Livewire::test(EntityPicker::class, ['model' => Publisher::class, 'fieldName' => 'publisher', 'label' => 'Éditeur'])
            ->call('select', $a->id)
            ->assertDispatched('entity-changed', field: 'publisher', id: $a->id, name: '');
    }

    public function test_collection_picker_shows_the_publisher_and_follows_the_chosen_one(): void
    {
        $a = $this->publisher('Éditeur A');
        $b = $this->publisher('Éditeur B');
        $ca = $this->collection('Imaginaire', $a);
        $cb = $this->collection('Imaginaire', $b);
        $this->collection('Imaginaire sans éditeur', null);

        $picker = Livewire::test(EntityPicker::class, [
            'model' => Collection::class, 'fieldName' => 'collection', 'label' => 'Collection', 'selectOnly' => true, 'dependsOn' => 'publisher',
        ]);

        // Pas d'éditeur choisi : toutes, avec leur éditeur dans le libellé
        $labels = collect($picker->set('search', 'Imaginaire')->get('results'))->pluck('label')->all();
        $this->assertContains('Imaginaire (Éditeur A)', $labels);
        $this->assertContains('Imaginaire (Éditeur B)', $labels);
        $this->assertContains('Imaginaire sans éditeur (sans éditeur)', $labels);

        // Éditeur A choisi : seulement ses collections, sans répéter l'éditeur
        $picker->dispatch('entity-changed', field: 'publisher', id: $a->id, name: '');
        $results = $picker->get('results');
        $this->assertSame([$ca->id], array_column($results, 'id'));
        $this->assertSame('Imaginaire', $results[0]['label']);

        // Collection déjà choisie, puis changement d'éditeur : le choix est à refaire
        $picker->call('select', $ca->id)->assertSet('selectedId', $ca->id);
        $picker->dispatch('entity-changed', field: 'publisher', id: $b->id, name: '')->assertSet('selectedId', null);

        // Éditeur à créer : aucune collection existante
        $picker->dispatch('entity-changed', field: 'publisher', id: null, name: 'Nouvel éditeur')->set('search', 'Imaginaire')
            ->assertSet('results', []);

        // Un autre champ ne change rien
        $picker->dispatch('entity-changed', field: 'author1', id: 5, name: '')->assertSet('parentId', null);
    }

    public function test_same_name_elsewhere_is_created_without_confirmation(): void
    {
        $member = User::factory()->role(UserRole::MEMBER)->create();
        $a = $this->publisher('Éditeur A');
        $b = $this->publisher('Éditeur B');
        $this->collection('Imaginaire', $a);

        $this->actingAs($member)->post('/admin/formulaires/ajout-collection', $this->data(['publisher_id' => $b->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Collection::where('name', 'Imaginaire')->count());
    }

    public function test_same_name_at_the_same_publisher_needs_confirmation(): void
    {
        $member = User::factory()->role(UserRole::MEMBER)->create();
        $a = $this->publisher('Éditeur A');
        $this->collection('Imaginaire', $a);

        $this->actingAs($member)->post('/admin/formulaires/ajout-collection', $this->data(['publisher_id' => $a->id]))
            ->assertSessionHasErrors('name');
        $this->assertSame(1, Collection::count());

        $this->post('/admin/formulaires/ajout-collection', $this->data(['publisher_id' => $a->id, 'homonym' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Collection::count());
    }

    public function test_without_publisher_only_publisherless_collections_count(): void
    {
        $member = User::factory()->role(UserRole::MEMBER)->create();
        $this->collection('Imaginaire', $this->publisher('Éditeur A'));

        $this->actingAs($member)->post('/admin/formulaires/ajout-collection', $this->data())->assertSessionHasNoErrors();
        $this->assertSame(2, Collection::count());

        $this->post('/admin/formulaires/ajout-collection', $this->data())->assertSessionHasErrors('name');
        $this->assertSame(2, Collection::count());
    }

    public function test_page_displays_with_publisher_first(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create())
            ->get('/admin/formulaires/ajout-collection')->assertOk()->assertSeeInOrder(['Éditeur', 'Nom *']);
    }
}
