<?php

namespace Tests\Feature;

use App\Bdfi\Import\BookImporter;
use App\Bdfi\Import\ImportOptions;
use App\Bdfi\Import\WebInteractor;
use App\Models\Country;
use App\Models\Publisher;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Import COL : épisodes de feuilleton (marque ")") rattachés comme variante au texte complet */
class SerialEpisodeImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        Publisher::create(['name' => 'Fleuve Noir', 'year_start' => 1950, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
    }

    private function root(string $titre): Title
    {
        return Title::create(['name' => $titre, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
    }

    private function book(string $titre, bool $feuilleton, string $isbn = '2-000-00000-0'): array
    {
        $authors = [['auteur_prenom' => 'Pierre', 'auteur_nom' => 'Monneret', 'auteur_role' => 'author']];

        return [
            'editeur' => 'Fleuve Noir', 'collection' => '', 'auteurs' => $authors, 'titre' => $titre, 'isbn' => $isbn, 'status' => 'paru',
            'approximate_parution' => '2025-11-00', 'support' => 'papier', 'format' => 'gf', 'type_ouvrage' => 'roman', 'est_genre' => 'oui',
            'sommaire' => [['titre' => $titre, 'auteurs' => $authors, 'type_texte' => 'novel', 'est_genre' => 'oui',
                'feuilleton' => $feuilleton ? 'oui' : 'non']],
        ];
    }

    private function import(array ...$books): array
    {
        return (new BookImporter(new ImportOptions(dryRun: false, stepByStep: false, bookByBook: false), new WebInteractor()))->run($books);
    }

    public function test_episode_is_attached_to_the_complete_text_as_a_variant(): void
    {
        $root = $this->root("Premier contact avec l'univers");

        $stats = $this->import($this->book("Premier contact avec l'univers - 35", true));

        $episode = Title::where('name', "Premier contact avec l'univers - 35")->sole();
        $this->assertSame($root->id, $episode->parent_id);
        $this->assertSame('feuilleton', $episode->getRawOriginal('variant_type'));
        $this->assertSame(["« Premier contact avec l'univers - 35 » → « Premier contact avec l'univers » #{$root->id}"], $stats['episodes_attached']);
        $this->assertSame([], $stats['episodes_not_attached']);
    }

    public function test_episode_without_a_matching_complete_text_is_left_as_a_first_publication(): void
    {
        $stats = $this->import($this->book("Un roman jamais vu ailleurs - 12", true));

        $episode = Title::where('name', "Un roman jamais vu ailleurs - 12")->sole();
        $this->assertNull($episode->parent_id);
        $this->assertSame('premier', $episode->getRawOriginal('variant_type'));
        $this->assertSame([], $stats['episodes_attached']);
        $this->assertSame(['« Un roman jamais vu ailleurs - 12 » : texte complet « Un roman jamais vu ailleurs » introuvable'], $stats['episodes_not_attached']);
    }

    public function test_an_ambiguous_match_is_left_for_manual_linking(): void
    {
        $this->root('Les Voiles impénétrables');
        $this->root('Les Voiles impénétrables');   // homonyme : impossible de choisir automatiquement

        $stats = $this->import($this->book('Les Voiles impénétrables - 2', true));

        $episode = Title::where('name', 'Les Voiles impénétrables - 2')->sole();
        $this->assertNull($episode->parent_id);
        $this->assertSame(['« Les Voiles impénétrables - 2 » : 2 textes « Les Voiles impénétrables » trouvés (ambigu)'], $stats['episodes_not_attached']);
    }

    /** Marqué feuilleton, mais le titre n'indique aucun numéro d'épisode ("Titre - N") : aucune tentative de rattachement */
    public function test_a_serial_title_without_an_episode_number_is_imported_normally(): void
    {
        $stats = $this->import($this->book('Basis n° 105', true));

        $title = Title::where('name', 'Basis n° 105')->sole();
        $this->assertNull($title->parent_id);
        $this->assertSame('premier', $title->getRawOriginal('variant_type'));
        $this->assertSame([], $stats['episodes_attached']);
        $this->assertSame([], $stats['episodes_not_attached']);
    }
}
