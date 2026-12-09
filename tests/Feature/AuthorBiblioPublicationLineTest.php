<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Country;
use App\Models\Publication;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bibliographie d'un auteur : "in <ouvrage>" omis quand la publication ne contient que l'oeuvre (niveau 0, même titre) */
class AuthorBiblioPublicationLineTest extends TestCase
{
    use RefreshDatabase;

    private function publication(string $name): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2024-10-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_helper_omits_in_only_for_a_level_zero_content_with_the_same_title(): void
    {
        $title = Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        $same = $this->publication('silo');
        $other = $this->publication('Trilogie Silo');
        $title->publications()->attach($same->id, ['level' => 0, 'order' => 1]);
        $title->publications()->attach($other->id, ['level' => 1, 'order' => 1]);

        $byName = $title->publications()->get()->keyBy('name');

        $this->assertTrue(PublicationIsTitleItself($byName['silo'], $title));
        $this->assertFalse(PublicationIsTitleItself($byName['Trilogie Silo'], $title));

        // Niveau 0 mais titre différent (paratexte, titre de publication distinct) : on garde "in"
        $title->publications()->updateExistingPivot($other->id, ['level' => 0]);
        $this->assertFalse(PublicationIsTitleItself($title->publications()->get()->keyBy('name')['Trilogie Silo'], $title));
    }

    public function test_author_page_shows_in_only_where_needed(): void
    {
        $country = Country::create(['name' => 'France', 'nationality' => 'française', 'code' => 'FR', 'internal_order' => 1]);
        $author = Author::create(['name' => 'Howey', 'first_name' => 'Hugh', 'country_id' => $country->id,
            'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide']);
        $title = Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier', 'copyright' => '2011-00-00',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        $author->titles()->attach($title->id);
        $alone = $this->publication('Silo');
        $omnibus = $this->publication('Intégrale des Silo');
        $title->publications()->attach($alone->id, ['level' => 0, 'order' => 1]);
        $title->publications()->attach($omnibus->id, ['level' => 1, 'order' => 1]);

        $html = $this->get('/auteurs/' . $author->slug)->assertOk()->getContent();

        $this->assertStringContainsString('Intégrale des Silo', $html);
        $this->assertSame(1, substr_count($html, '<i>in</i>'));
        $this->assertStringContainsString("href='/publications/{$alone->slug}'>éditeur non renseigné", $html);
    }
}
