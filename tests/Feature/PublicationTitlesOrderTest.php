<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\TableOfContent;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Le sommaire d'une publication suit le champ "order" de table_of_content, pas l'ordre de création des lignes */
class PublicationTitlesOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_titles_follow_the_order_field(): void
    {
        $publication = Publication::create([
            'status' => 'paru', 'name' => 'Recueil', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
        // lignes créées dans un ordre différent de celui du sommaire
        foreach (['Troisième' => 3, 'Premier' => 1, 'Deuxième' => 2] as $name => $order) {
            $title = Title::create([
                'name' => $name, 'type' => 'novella', 'variant_type' => 'premier',
                'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            ]);
            TableOfContent::create(['publication_id' => $publication->id, 'title_id' => $title->id, 'level' => 1, 'order' => $order]);
        }

        $this->assertSame(['Premier', 'Deuxième', 'Troisième'], $publication->titles()->pluck('name')->all());
        $this->assertSame(['Premier', 'Deuxième', 'Troisième'], Publication::with('titles')->find($publication->id)->titles->pluck('name')->all());
    }
}
