<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\PopulateTracking;
use App\Models\Collection;
use App\Models\PopulateItem;
use App\Models\Publication;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Suivi des données V2 (/admin/suivi-enrichissement-base-v2), consultation */
class PopulateTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/suivi-enrichissement-base-v2';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->role(UserRole::PROPONENT)->create(['id' => 10, 'name' => 'Alice']);   // 1 à 9 : comptes réservés
        $this->actingAs($this->user);
    }

    private function publisher(string $name): Publisher
    {
        return Publisher::create(['name' => $name, 'year_start' => 2000, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
    }

    private function collection(Publisher $publisher, string $name, ?Collection $parent = null): Collection
    {
        return Collection::create(['publisher_id' => $publisher->id, 'name' => $name, 'shortname' => $name, 'year_start' => 1990,
            'type' => 'collection', 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide', 'parent_id' => $parent?->id]);
    }

    private function publication(Publisher $publisher, array $collections = [], array $values = []): Publication
    {
        $publication = Publication::create($values + [
            'status' => 'paru', 'name' => 'Livre', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false, 'publisher_id' => $publisher->id,
        ]);
        foreach ($collections as $collection) {
            $collection->allPublications()->attach($publication->id, ['order' => 1]);
        }

        return $publication;
    }

    private function item(string $publisher, string $collection, array $values = []): PopulateItem
    {
        return PopulateItem::create($values + ['collection_id' => $this->collection($this->publisher($publisher), $collection)->id]);
    }

    /** Noms affichés dans la liste */
    private function listed(array $filters = []): array
    {
        $component = Livewire::test(PopulateTracking::class);
        foreach ($filters as $name => $value) {
            $component->set($name, $value);
        }

        return $component->viewData('items')->map->subjectName()->all();
    }

    public function test_simple_users_are_refused(): void
    {
        $this->actingAs(User::factory()->role(UserRole::USER)->create());
        $this->get(self::URL)->assertRedirect('/');
        Livewire::test(PopulateTracking::class)->assertForbidden();
    }

    public function test_visitors_are_refused(): void
    {
        $this->app['auth']->forgetGuards();
        $this->get(self::URL)->assertRedirect();
    }

    public function test_default_list_shows_current_lines_and_the_ones_waiting_for_me(): void
    {
        $this->item('Pocket', 'Terreur', ['global_status' => 'en_cours']);
        $this->item('Albin', 'Wiz', ['global_status' => 'ok', 'assigned_user_id' => $this->user->id]);
        $this->item('Denoël', 'Lunes', ['global_status' => 'ok', 'assigned_user_id' => 999]);

        // Triées par éditeur
        $this->assertSame(['Wiz', 'Terreur'], $this->listed());
        $this->assertSame(['Wiz', 'Lunes', 'Terreur'], $this->listed(['status' => 'tous']));
        // Une recherche porte sur toutes les lignes, sans tenir compte des accents
        $this->assertSame(['Lunes'], $this->listed(['search' => 'denoel']));
    }

    public function test_filters(): void
    {
        $year = (int) now()->year;
        $this->item('A', 'Retard', ['global_status' => 'ok', 'global_year' => $year - 1, 'is_active' => true]);
        $this->item('B', 'Ajour', ['global_status' => 'ok', 'global_year' => $year, 'is_active' => true]);
        $this->item('C', 'Arretee', ['global_status' => 'ok', 'global_year' => $year - 1, 'is_active' => false]);
        $this->item('D', 'Neuve', ['assigned_user_id' => 999]);

        $this->assertSame(['Retard'], $this->listed(['status' => 'a_mettre_a_jour']));
        $this->assertSame(['Neuve'], $this->listed(['status' => 'vide']));
        $this->assertSame(['Arretee'], $this->listed(['active' => 'non']));
        $this->assertSame(['Neuve'], $this->listed(['active' => 'vide']));
        $this->assertSame(['Retard', 'Ajour', 'Arretee'], $this->listed(['assigned' => 'personne']));
        $this->assertSame(['Neuve'], $this->listed(['assigned' => '999']));

        // Quelqu'un en action, quel qu'il soit
        $this->item('E', 'Suivie', ['global_status' => 'ok', 'assigned_user_id' => $this->user->id]);
        $this->assertSame(['Neuve', 'Suivie'], $this->listed(['assigned' => 'tous']));
    }

    public function test_line_has_its_own_address_and_shows_its_states_and_comments(): void
    {
        $item = $this->item('Pocket', 'Terreur', ['global_status' => 'ok', 'global_year' => 2025, 'is_active' => true,
            'cover_3d_status' => 'a_faire', 'excel_files' => 'Terreur.xls', 'assigned_user_id' => 999]);
        $item->comments()->create(['content' => 'Repris <b>tel quel</b>']);
        $item->comments()->create(['content' => 'Vu', 'user_id' => $this->user->id, 'is_settled' => true]);

        $this->get(self::URL . '?statut=tous&ligne=' . $item->id)->assertOk()
            ->assertSee('OK 2025')->assertSee('Terreur.xls')->assertSee('inconnu')
            ->assertSee('Reprise de la feuille')->assertSee('Repris <b>tel quel</b>')
            ->assertSee('Alice')->assertSee('réglé')
            ->assertSee('/collections/' . $item->collection->slug)
            ->assertDontSee('/filament/collections/');   // pas ouvrable par un contributeur

        $this->actingAs(User::factory()->role(UserRole::GUEST)->create());
        $this->get(self::URL . '?ligne=' . $item->id)->assertOk()->assertSee('/filament/collections/' . $item->collection_id);

        $this->get(self::URL . '?ligne=99999')->assertOk()->assertSee('existe plus');
    }

    public function test_publications_are_counted_without_the_collections_tracked_elsewhere(): void
    {
        $publisher = $this->publisher('Lumen');
        $set = $this->collection($publisher, 'Ensemble');
        $child = $this->collection($publisher, 'Fille', $set);
        $tracked = $this->collection($publisher, 'Suivie', $set);
        $this->publication($publisher, [$set], ['is_verified' => true]);
        $this->publication($publisher, [$child]);
        $this->publication($publisher, [$child], ['status' => 'annonce']);
        $this->publication($publisher, [$tracked]);
        $this->publication($publisher);

        $all = PopulateItem::create(['publisher_id' => $publisher->id, 'publisher_scope' => 'toutes']);
        $this->assertSame(4, $all->publicationsQuery()->count());
        PopulateItem::create(['collection_id' => $tracked->id]);
        $this->assertSame(3, $all->publicationsQuery()->count());
        $setItem = PopulateItem::create(['collection_id' => $set->id]);
        $this->assertSame(2, $setItem->publicationsQuery()->count());
        $all->update(['publisher_scope' => 'hors_collection']);
        $this->assertSame(1, $all->fresh()->publicationsQuery()->count());

        $this->get(self::URL . '?ligne=' . $setItem->id)->assertSee('2 (1 vérifié)')->assertSee('Ensemble, avec : Fille, Suivie');
    }

    public function test_csv_export_contains_the_displayed_list(): void
    {
        $this->item('Pocket', 'Terreur', ['global_status' => 'en_cours'])->comments()->create(['content' => 'À revoir']);
        $this->item('Albin', 'Wiz', ['global_status' => 'ok', 'excel_files' => '=1+1']);

        $csv = fn ($component) => base64_decode($component->call('export')->effects['download']['content']);

        $current = $csv(Livewire::test(PopulateTracking::class));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $current);
        $this->assertStringContainsString('À revoir', $current);
        $this->assertStringNotContainsString('Wiz', $current);
        $this->assertStringContainsString("'=1+1", $csv(Livewire::test(PopulateTracking::class)->set('status', 'tous')));
    }

    private function as(UserRole $role): User
    {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_only_administrators_change_fields(): void
    {
        $item = $this->item('Pocket', 'Terreur', ['global_status' => 'a_faire']);
        $page = fn () => Livewire::test(PopulateTracking::class)->call('show', $item->id);

        foreach ([UserRole::PROPONENT, UserRole::GUEST, UserRole::MEMBER] as $role) {
            $this->as($role);
            $page()->assertDontSee('setField')->call('setField', 'global_status', 'ok')->assertForbidden();
            $page()->call('deleteItem')->assertForbidden();
        }
        $this->assertSame('a_faire', $item->fresh()->global_status->value);

        $admin = $this->as(UserRole::ADMIN);
        $page()->assertSee('setField')
            ->call('setField', 'global_status', 'ok')->assertSee('Enregistré.')
            ->call('setField', 'global_year', '2026')
            ->call('setField', 'is_active', '1')
            ->call('setField', 'price_status', 'en_cours')->assertSee('background-color: #fef3a5')->assertSee('enregistrés à la volée')
            ->call('setField', 'cover_3d_status', 'na')
            ->call('setField', 'assigned_user_id', (string) $this->user->id)
            ->call('setField', 'excel_files', " A.xls\nB.xls ")
            ->assertHasNoErrors();
        $item->refresh();
        $this->assertSame('OK 2026', $item->globalLabel());
        $this->assertTrue($item->is_active);
        $this->assertSame('en_cours', $item->price_status->value);
        $this->assertSame('na', $item->cover_3d_status->value);
        $this->assertSame($this->user->id, $item->assigned_user_id);
        $this->assertSame("A.xls\nB.xls", $item->excel_files);
        $this->assertSame($admin->id, $item->updated_by);

        // Retour à vide, valeurs refusées, champ non modifiable
        $page()->call('setField', 'global_year', '')->assertHasNoErrors()
            ->call('setField', 'global_year', '26')->assertHasErrors('global_year')
            ->call('setField', 'price_status', 'nimporte')->assertHasErrors('price_status')
            ->call('setField', 'assigned_user_id', '99999')->assertHasErrors('assigned_user_id');
        $page()->call('setField', 'collection_id', '1')->assertNotFound();
        $this->assertNull($item->fresh()->global_year);
        $this->assertSame('en_cours', $item->fresh()->price_status->value);
    }

    public function test_everyone_comments_and_edits_only_its_own_comments(): void
    {
        $item = $this->item('Pocket', 'Terreur');
        $imported = $item->comments()->create(['content' => 'Repris']);
        $page = fn () => Livewire::test(PopulateTracking::class)->call('show', $item->id);

        $page()->set('newComment', '  ')->call('addComment')->assertHasErrors('newComment');
        $page()->set('newComment', 'À revoir')->set('newAssigned', (string) $this->user->id)->call('addComment')
            ->assertHasNoErrors()->assertSee('À revoir')->assertSet('newComment', '');
        $mine = $item->comments()->where('user_id', $this->user->id)->sole();
        $this->assertSame($this->user->id, $item->fresh()->assigned_user_id);

        // Sans choix, la personne en action ne change pas
        $page()->set('newComment', 'Encore')->call('addComment');
        $this->assertSame($this->user->id, $item->fresh()->assigned_user_id);

        $this->travel(1)->days();
        $page()->call('editComment', $mine->id)->assertSet('editingText', 'À revoir')
            ->set('editingText', 'Revu')->call('saveComment')->assertSee('modifié le');
        $this->assertSame('Revu', $mine->fresh()->content);
        $page()->call('editComment', $imported->id)->assertForbidden();
        $page()->call('toggleSettled', $mine->id)->assertForbidden();

        // L'administrateur règle et rouvre, mais ne modifie pas les commentaires des autres
        $this->as(UserRole::ADMIN);
        $page()->call('editComment', $mine->id)->assertForbidden();
        $page()->set('editingId', $mine->id)->set('editingText', 'Non')->call('saveComment')->assertForbidden();
        $page()->call('toggleSettled', $imported->id)->assertSee('Commentaire réglé.');
        $this->assertTrue($imported->fresh()->is_settled);
        $page()->call('toggleSettled', $imported->id);
        $this->assertFalse($imported->fresh()->is_settled);

        $page()->set('newComment', 'Fini')->set('newAssigned', 'personne')->call('addComment');
        $this->assertNull($item->fresh()->assigned_user_id);

        // Un commentaire d'une autre ligne n'est pas accessible
        $other = $this->item('Albin', 'Wiz')->comments()->create(['content' => 'Ailleurs']);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $page()->call('toggleSettled', $other->id);
    }

    public function test_reserved_accounts_cannot_be_put_in_action(): void
    {
        User::factory()->role(UserRole::ADMIN)->create(['id' => 9, 'name' => 'robot']);
        $item = $this->item('Pocket', 'Terreur');
        $this->as(UserRole::ADMIN);
        $page = fn () => Livewire::test(PopulateTracking::class)->call('show', $item->id);

        $this->assertTrue($page()->viewData('assignable')->has(10));
        $this->assertFalse($page()->viewData('assignable')->has(9));
        $page()->call('setField', 'assigned_user_id', '9')->assertHasErrors('assigned_user_id');
        $page()->set('newComment', 'Test')->set('newAssigned', '9')->call('addComment')->assertHasErrors('newAssigned');
        $this->assertNull($item->fresh()->assigned_user_id);
    }

    public function test_members_add_lines_and_administrators_remove_them(): void
    {
        $publisher = $this->publisher('Lumen');
        $collection = $this->collection($publisher, 'Nouvelle');
        foreach ([UserRole::PROPONENT, UserRole::GUEST] as $role) {
            $this->as($role);
            Livewire::test(PopulateTracking::class)->assertDontSee('Ajouter une ligne')->call('addItem', $collection->id)->assertForbidden();
        }

        $this->as(UserRole::MEMBER);
        Livewire::test(PopulateTracking::class)->set('adding', true)->set('addSearch', 'lumen nouv')->assertSee('Nouvelle (Lumen)')
            ->call('addItem', $collection->id)->assertSee('Ligne ajoutée')->assertSet('adding', false)
            ->call('addItem', $collection->id)->assertSee('existait déjà')
            ->call('addItem', $publisher->id, 'toutes')->assertSee('toutes collections');
        $this->assertSame(2, PopulateItem::count());
        $item = PopulateItem::firstWhere('collection_id', $collection->id);
        $this->assertSame('a_faire', $item->global_status->value);

        $item->comments()->create(['content' => 'x']);
        $this->as(UserRole::ADMIN);
        Livewire::test(PopulateTracking::class)->call('show', $item->id)
            ->assertSee('Commenter')->assertDontSee('Retirer cette ligne') // lien caché pour l'instant
            ->call('deleteItem')->assertSet('itemId', null);
        $this->assertSame(1, PopulateItem::count());
        $this->assertDatabaseCount('populate_comments', 0);
        $this->assertNotNull($collection->fresh());
    }

    public function test_forgotten_collections_exclude_the_covered_ones(): void
    {
        $a = $this->publisher('Albin');
        $b = $this->publisher('Bragelonne');
        $set = $this->collection($a, 'Ensemble');
        foreach ([$set, $this->collection($a, 'Fille', $set), $this->collection($a, 'Oubliee'), $this->collection($b, 'Couverte')] as $c) {
            $c->is_in_v2beta = true;
            $c->save();
        }
        $this->collection($a, 'Hors beta');
        PopulateItem::create(['collection_id' => $set->id]);
        PopulateItem::create(['publisher_id' => $b->id, 'publisher_scope' => 'toutes']);

        $this->as(UserRole::MEMBER);
        $names = Livewire::test(PopulateTracking::class)->set('adding', true)->viewData('forgotten')->pluck('name')->all();
        $this->assertSame(['Oubliee'], $names);
    }

    public function test_admin_home_counts_the_lines_waiting_for_the_user(): void
    {
        $this->get('/admin')->assertOk()->assertDontSee('Action en attente pour vous');
        $this->item('Pocket', 'Terreur', ['assigned_user_id' => $this->user->id]);
        $this->get('/admin')->assertOk()->assertSee('Action en attente pour vous : 1');
    }
}
