<?php

namespace Tests\Feature;

use App\Bdfi\TitleSimilarity;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapprochement des textes (doublons, variantes) et rapport des doublons */
class TitleDuplicatesTest extends TestCase
{
    use RefreshDatabase;

    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->author = Author::create(['name' => 'Bloch', 'first_name' => 'Robert']);
    }

    private function title(string $name, array $extra = [], ?Author $author = null): Title
    {
        $title = Title::create($extra + [
            'name' => $name, 'type' => 'shortstory', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
        $title->authors()->attach(($author ?? $this->author)->id);

        return $title;
    }

    private function translated(string $name, string $translators, array $extra = []): Title
    {
        return $this->title($name, $extra + ['title_vo' => 'Daybroke', 'copyright' => '1958', 'translators' => $translators]);
    }

    /** Catégorie de la paire formée par deux textes */
    private function category(Title $a, Title $b): ?string
    {
        foreach ((new TitleSimilarity)->pairs() as $pair) {
            if ([$pair['a'], $pair['b']] === [min($a->id, $b->id), max($a->id, $b->id)]) {
                return $pair['category'];
            }
        }

        return null;
    }

    public function test_untranslated_homonyms_are_certain_duplicates_whatever_the_case_accents_and_dashes(): void
    {
        $a = $this->title('Saint-Judas de la nuit');
        $b = $this->title('saint judas de la Nuit');

        $this->assertSame(TitleSimilarity::CERTAIN, $this->category($a, $b));
    }

    public function test_a_translation_is_a_certain_duplicate_when_title_vo_date_and_translators_match(): void
    {
        $a = $this->translated("A l'aube du grand soir", 'IZABELLE P.J.');
        $b = $this->translated("À l'aube du grand soir", 'Izabelle P.-J.');

        $this->assertSame(TitleSimilarity::CERTAIN, $this->category($a, $b));
    }

    public function test_a_missing_translator_makes_a_probable_duplicate(): void
    {
        $a = $this->translated("A l'aube du grand soir", 'IZABELLE P.J.');
        $b = $this->translated("A l'aube du grand soir", '');

        $this->assertSame(TitleSimilarity::PROBABLE, $this->category($a, $b));
        $this->assertSame([['ids' => [$a->id, $b->id], 'categories' => ['probable'], 'differences' => [], 'gaps' => ['traducteur']]],
            TitleSimilarity::groups([TitleSimilarity::CERTAIN, TitleSimilarity::PROBABLE]));
    }

    public function test_other_translators_a_revised_translation_or_a_leading_article_make_variants(): void
    {
        $first = $this->translated("A l'aube du grand soir", 'GREGOIRE Catherine');
        $revised = $this->translated("A l'aube du grand soir", 'GREGOIRE Catherine + DURASTANTI Pierre-Paul & GIRARD Olivier');
        $other = $this->translated("A l'aube du grand soir", 'DAY Thomas');
        $a = $this->title('Retour du météore');
        $b = $this->title('Le Retour du météore');

        $this->assertSame(TitleSimilarity::VARIANT, $this->category($first, $revised));
        $this->assertSame(TitleSimilarity::VARIANT, $this->category($first, $other));
        $this->assertSame(TitleSimilarity::VARIANT, $this->category($a, $b));
        $this->assertSame([], TitleSimilarity::groups([TitleSimilarity::CERTAIN, TitleSimilarity::PROBABLE]));
    }

    public function test_a_different_vo_date_alone_is_set_apart(): void
    {
        $a = $this->translated('La Roue brisée', 'PAGEL Michel', ['copyright' => '1990']);
        $b = $this->translated('La Roue brisée', 'PAGEL Michel', ['copyright' => '2013']);

        $this->assertSame(TitleSimilarity::VO_DATE, $this->category($a, $b));
    }

    public function test_unrelated_texts_are_not_paired(): void
    {
        $stranger = Author::create(['name' => 'Autre', 'first_name' => 'Un']);
        $story = $this->title('La Flamme noire');
        $this->title('La Flamme noire', ['type' => 'collection']);   // recueil et texte homonyme
        $this->title('La Flamme noire', [], $stranger);               // autre auteur, non relié
        $this->title('Préface', ['type' => 'preface']);
        $this->title('Préface', ['type' => 'preface']);              // type générique
        $parent = $this->title('Le Crâne');
        $this->title('Le Crâne', ['parent_id' => $parent->id, 'variant_type' => 'signature']); // déjà rattachés
        $this->title('Tigane - 1', ['title_vo' => 'Tigana', 'translators' => 'X']);
        $this->title('Tigane - 2', ['title_vo' => 'Tigana', 'translators' => 'X']); // volumes d'un roman découpé

        $this->assertSame([], (new TitleSimilarity)->pairs());
        $this->assertNotNull($story);
    }

    public function test_a_signature_of_the_author_is_compared_as_a_variant(): void
    {
        $pseudo = Author::create(['name' => 'Flanders', 'first_name' => 'John']);
        $this->author->signatures()->attach($pseudo->id);
        $a = $this->title('Samson et Dalila');
        $b = $this->title('Samson et Dalila', [], $pseudo);

        $this->assertSame(TitleSimilarity::VARIANT, $this->category($a, $b));
    }

    public function test_report_page_lists_certain_and_probable_duplicates(): void
    {
        $this->title('Sovok');
        $this->title('Sovok');
        $this->translated('Daybroke en français', 'IZABELLE');
        $this->translated('Daybroke en français', '');
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/doublons-textes')
            ->assertOk()
            ->assertSee('Doublons certains : 1 groupe(s)')
            ->assertSee('Doublons probables : 1 groupe(s)')
            ->assertSee("manque d'un côté : traducteur");
    }
}
