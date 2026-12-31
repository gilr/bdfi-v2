<?php

namespace Tests\Feature;

use App\Models\Cycle;
use App\Models\Publication;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page série : lignes de publication présentées comme dans la bibliographie d'un auteur, variantes comprises */
class SeriesPublicationLineTest extends TestCase
{
    use RefreshDatabase;

    private function publication(string $name): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2006-10-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_publications_of_the_text_and_of_its_variant(): void
    {
        $cycle = Cycle::create(['name' => 'Vampire Junction', 'type' => 'serie', 'quality' => 'vide']);
        $base = ['type' => 'novel', 'copyright' => '1984-00-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu'];
        $parent = Title::create($base + ['name' => 'Junction', 'variant_type' => 'premier']);
        $variant = Title::create($base + ['name' => 'Junction', 'variant_type' => 'traduction', 'parent_id' => $parent->id]);
        // La variante est aussi rattachée au cycle : elle ne doit pas être répétée
        $cycle->titles()->attach([$parent->id => ['number' => '1', 'order' => 1], $variant->id => ['number' => '1', 'order' => 1]]);

        [$alone, $omnibus, $revised] = [$this->publication('Junction'), $this->publication('Intégrale'), $this->publication('Junction')];
        $parent->publications()->attach($alone->id, ['level' => 0, 'order' => 1]);
        $parent->publications()->attach($omnibus->id, ['level' => 1, 'order' => 1]);
        $variant->publications()->attach($revised->id, ['level' => 0, 'order' => 1]);

        $html = $this->get('/series/' . $cycle->slug)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<i>in</i>'));
        $this->assertSame(1, substr_count($html, "href='/publications/{$omnibus->slug}'> Intégrale</a>"));
        foreach ([$alone, $revised] as $publication) {
            $this->assertSame(1, substr_count($html, "href='/publications/{$publication->slug}'>éditeur non renseigné"));
        }
    }
}
