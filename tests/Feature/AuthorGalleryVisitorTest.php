<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Country;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Galerie d'un auteur vue par un visiteur non connecté : une publication sans éditeur ne doit pas faire planter la page */
class AuthorGalleryVisitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_sees_gallery_with_a_publication_without_publisher(): void
    {
        $country = Country::create(['name' => 'France', 'nationality' => 'française', 'code' => 'FR', 'internal_order' => 1]);
        $author = Author::create(['name' => 'Limat', 'first_name' => 'Maurice', 'country_id' => $country->id,
            'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide']);
        $publication = Publication::create([
            'status' => 'paru', 'name' => 'Monsieur Cosmos', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '1966-00-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false, 'cover_front' => 'cosmos10',
        ]);
        $author->publications()->attach($publication->id, ['role' => 'author']);

        $this->get('/auteurs/' . $author->slug)
            ->assertOk()
            ->assertSee('v_cosmos10.jpg', false)
            ->assertDontSee('Editeur inconnu');
    }
}
