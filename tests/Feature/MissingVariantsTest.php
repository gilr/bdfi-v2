<?php

namespace Tests\Feature;

use App\Bdfi\Reports\MissingVariants;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapport des variantes potentiellement manquantes */
class MissingVariantsTest extends TestCase
{
    use RefreshDatabase;

    private function title(string $name, Author $author, array $extra = []): Title
    {
        $title = Title::create($extra + [
            'name' => $name, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
        $title->authors()->attach($author->id);

        return $title;
    }

    public function test_untranslated_homonyms_of_the_same_author_or_signature_are_grouped(): void
    {
        $author = Author::create(['name' => 'Paris', 'first_name' => 'Alain']);
        $pseudo = Author::create(['name' => 'Pseudo', 'first_name' => 'Un']);
        $author->signatures()->attach($pseudo->id);
        $stranger = Author::create(['name' => 'Autre', 'first_name' => 'Un']);

        $a = $this->title('Achéron', $author);
        $b = $this->title('Achéron', $author);
        $c = $this->title('Achéron', $pseudo);
        $this->title('Achéron', $stranger);                          // autre auteur : homonyme
        $this->title('Achéron', $author, ['type' => 'shortstory']);  // autre type
        $this->title('Achéron', $author, ['title_vo' => 'Acheron']); // traduit
        $this->title('Préface', $author, ['type' => 'preface']);
        $this->title('Préface', $author, ['type' => 'preface']);     // type générique ignoré

        $this->assertSame([[$a->id, $b->id, $c->id]], MissingVariants::detect()['same_name']);
    }

    public function test_texts_already_attached_to_the_same_parent_are_ignored(): void
    {
        $author = Author::create(['name' => 'Tubb', 'first_name' => 'E.C.']);
        $parent = $this->title('Le Navire étoile', $author, ['title_vo' => 'Star Ship']);
        $this->title('Le Navire étoile', $author, ['title_vo' => 'Star Ship', 'parent_id' => $parent->id, 'variant_type' => 'traduction']);
        $other = $this->title('Objectif Pollux', $author, ['title_vo' => 'Star Ship']);

        $groups = MissingVariants::detect();
        $this->assertSame([], $groups['same_name']);
        // Le texte isolé est rapproché du parent comme de sa variante
        $this->assertCount(1, $groups['same_vo']);
        $this->assertContains($other->id, $groups['same_vo'][0]);
        $this->assertContains($parent->id, $groups['same_vo'][0]);
    }

    public function test_split_volumes_and_unknown_original_titles_are_ignored(): void
    {
        $author = Author::create(['name' => 'Stephenson', 'first_name' => 'Neal']);
        $this->title('Anatèm - Tome 1', $author, ['title_vo' => 'Anathem']);
        $this->title('Anatèm - Tome 2', $author, ['title_vo' => 'Anathem']);
        $this->title('Un', $author, ['title_vo' => '?']);
        $this->title('Deux', $author, ['title_vo' => '?']);

        $this->assertSame([], MissingVariants::detect()['same_vo']);
    }

    public function test_report_page_lists_the_groups_with_links(): void
    {
        $author = Author::create(['name' => 'Bloch', 'first_name' => 'Robert']);
        $a = $this->title('A chacun son hobby', $author, ['title_vo' => 'Man With a Hobby']);
        $this->title('À chacun son hobby', $author, ['title_vo' => 'Man With a Hobby']);
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/variantes-manquantes')
            ->assertOk()
            ->assertSee('Textes traduits de même titre VO : 1 groupe(s)')
            ->assertSee('Man With a Hobby')
            ->assertSee("/admin/formulaires/gerer-variantes?titre={$a->id}", false);
    }
}
