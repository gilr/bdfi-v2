<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Collection;
use App\Models\Country;
use App\Models\Cycle;
use App\Models\Publication;
use App\Models\Publisher;
use App\Models\Reprint;
use App\Models\Title;
use App\Models\User;
use App\Support\PublicVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Publications is_visible = faux : absentes de toutes les pages publiques, toujours là en administration */
class InvisiblePublicationsTest extends TestCase
{
    use RefreshDatabase;

    private Author $author;
    private Author $translator;
    private Collection $collection;
    private Publisher $publisher;
    private Cycle $cycle;
    private Publication $hidden;

    protected function setUp(): void
    {
        parent::setUp();
        $country = Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        $person = fn ($name) => Author::create(['name' => $name, 'first_name' => 'Jay', 'nom_bdfi' => mb_strtoupper($name) . ' Jay',
            'country_id' => $country->id, 'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide']);
        $this->author = $person('Asher');
        $this->translator = $person('Peronny');
        $this->publisher = Publisher::create(['name' => 'Albin', 'year_start' => 2000, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
        $this->collection = Collection::create(['name' => 'Wiz', 'shortname' => 'Wiz', 'year_start' => 1990, 'type' => 'collection',
            'publisher_id' => $this->publisher->id, 'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);
        $this->cycle = Cycle::create(['name' => 'Sagas', 'type' => 'serie', 'quality' => 'vide']);

        $this->publication('Alpha', 1);
        $this->hidden = $this->publication('Masque', 2);
        $this->publication('Gamma', 3);
        $this->hidden->update(['is_visible' => false]);
    }

    private function publication(string $name, int $order): Publication
    {
        $publication = Publication::create([
            'status' => 'paru', 'name' => "Livre $name", 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'publisher_id' => $this->publisher->id, 'approximate_parution' => '2024-01-01', 'is_genre' => 'oui', 'genre_stat' => 'sf',
            'target_audience' => 'inconnu', 'isbn' => '?', 'is_verified' => false, 'cover_front' => 'couv',
        ]);
        $title = Title::create(['name' => "Texte $name", 'type' => 'novel', 'variant_type' => 'premier', 'copyright' => '2024',
            'translators' => 'PERONNY Jay', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        $title->authors()->attach($this->author);
        $title->cycles()->attach($this->cycle->id, ['number' => (string) $order, 'order' => $order]);
        $publication->titles()->attach($title->id, ['level' => 0, 'order' => 1]);
        $publication->authors()->attach($this->author->id, ['role' => 'author']);
        $publication->collections()->attach($this->collection->id, ['order' => $order]);

        return $publication;
    }

    private function assertHiddenOn(string $url): void
    {
        $this->assertDoesNotMatchRegularExpression('/(Livre|Texte) Masque/', $this->get($url)->assertOk()->getContent(), $url);
    }

    public function test_absent_from_public_lists_and_records(): void
    {
        foreach (["/auteurs/{$this->author->slug}", "/traducteurs/{$this->translator->slug}"] as $url) {
            $this->get($url)->assertOk()->assertSee('Texte Alpha');
            $this->assertHiddenOn($url);
        }
        $this->get("/collections/{$this->collection->slug}")->assertSee('Livre Alpha');
        $this->get("/series/{$this->cycle->slug}")->assertSee('Texte Alpha');
        foreach (["/collections/{$this->collection->slug}", "/series/{$this->cycle->slug}", "/editeurs/{$this->publisher->slug}",
            '/publications', '/publications/index/l', '/publications/search?s=Livre', '/oeuvres', '/oeuvres/index/t',
            '/oeuvres/search?s=Texte', '/site'] as $url) {
            $this->assertHiddenOn($url);
        }
    }

    public function test_direct_access_is_refused_even_to_an_administrator(): void
    {
        $this->get('/publications/livre-masque')->assertRedirect('publications');
        $this->get('/oeuvres/texte-masque')->assertRedirect('oeuvres');
        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create())
            ->get('/publications/livre-masque')->assertRedirect('publications');

        $this->hidden->update(['is_visible' => true]);
        $this->get('/publications/livre-masque')->assertOk();
        $this->get('/oeuvres/texte-masque')->assertOk();
    }

    public function test_collection_navigation_skips_it(): void
    {
        $this->assertMatchesRegularExpression('~<a data-nav="next"[^>]*href=\'/publications/livre-gamma\'~', $this->get('/publications/livre-alpha')->getContent());
        $html = $this->get('/publications/livre-gamma')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<a data-nav="prev"[^>]*href=\'/publications/livre-alpha\'~', $html);
        $this->assertStringNotContainsString('<a data-nav="last"', $html);
        $this->assertStringNotContainsString('<a data-nav="first"', $this->get('/publications/livre-alpha')->getContent());
    }

    public function test_a_text_also_published_elsewhere_stays_without_the_hidden_publication(): void
    {
        $text = $this->hidden->titles()->first();
        Publication::where('name', 'Livre Alpha')->first()->titles()->attach($text->id, ['level' => 1, 'order' => 2]);

        $html = $this->get("/oeuvres/{$text->slug}")->assertOk()->assertSee('Texte Masque')->assertSee('Livre Alpha')->getContent();
        $this->assertStringNotContainsString('Livre Masque', $html);
    }

    public function test_a_text_with_a_visible_variant_stays_because_the_variant_refers_to_it(): void
    {
        $text = $this->hidden->titles()->first();
        $variant = Title::where('name', 'Texte Gamma')->first();
        $variant->update(['parent_id' => $text->id, 'variant_type' => 'titre']);

        $this->get("/oeuvres/{$variant->slug}")->assertOk()->assertSee('Texte Masque');
    }

    public function test_a_hidden_text_disappears_but_not_its_publication(): void
    {
        Title::where('name', 'Texte Alpha')->first()->update(['is_visible' => false]);
        $urls = ["/auteurs/{$this->author->slug}", "/traducteurs/{$this->translator->slug}", "/series/{$this->cycle->slug}",
            '/oeuvres', '/oeuvres/index/t', '/oeuvres/search?s=Texte', '/site', '/publications/livre-alpha'];
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertDontSee('Texte Alpha');
        }
        $this->get('/publications/livre-alpha')->assertSee('Livre Alpha');
        $this->get('/oeuvres/texte-alpha')->assertRedirect('oeuvres');
        $this->get('/oeuvres/texte-gamma')->assertOk();
    }

    public function test_variants_follow_a_hidden_text_but_not_the_other_way_round(): void
    {
        $text = Title::where('name', 'Texte Alpha')->first();
        $variant = Title::where('name', 'Texte Gamma')->first();
        $variant->update(['parent_id' => $text->id, 'variant_type' => 'titre', 'is_visible' => false]);
        $this->get("/oeuvres/{$text->slug}")->assertOk()->assertSee('Texte Alpha')->assertDontSee('Texte Gamma');
        $this->get("/oeuvres/{$variant->slug}")->assertRedirect('oeuvres');

        $variant->update(['is_visible' => true]);
        $text->update(['is_visible' => false]);
        $this->get("/oeuvres/{$variant->slug}")->assertRedirect('oeuvres');
        $this->get("/auteurs/{$this->author->slug}")->assertOk()->assertDontSee('Texte');
        $this->get('/publications/livre-gamma')->assertOk()->assertDontSee('Texte Gamma');
    }

    public function test_its_reprints_are_hidden_too(): void
    {
        Reprint::create(['publication_id' => $this->hidden->id, 'approximate_parution' => '2025-05-12', 'ai' => '2025-05-12', 'is_verified' => false]);
        $slug = Reprint::first()->slug;
        $this->actingAs(User::factory()->role(UserRole::GUEST)->create());

        $this->assertHiddenOn('/retirages');
        $this->get("/retirages/$slug")->assertRedirect('retirages');
    }

    public function test_the_filter_never_applies_outside_public_pages(): void
    {
        $this->assertFalse(PublicVisibility::active());
        $this->assertSame(3, Publication::count());
        $this->assertSame(3, Title::count());

        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create())
            ->get('/admin/labs/collections/' . $this->collection->slug)->assertOk()->assertSee('Livre Masque');
    }
}
