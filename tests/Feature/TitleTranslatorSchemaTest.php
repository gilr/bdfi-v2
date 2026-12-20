<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Traducteurs, étape 2 : table de liaison œuvre / traducteur, indicateur et compteurs des auteurs */
class TitleTranslatorSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function title(): Title
    {
        return Title::create([
            'name' => 'Texte', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
    }

    public function test_existing_author_is_author_with_empty_counters(): void
    {
        $author = Author::create(['name' => 'Goimard', 'first_name' => 'Jacques'])->fresh();

        $this->assertTrue($author->is_author);
        $this->assertSame(0, $author->titles_count);
        $this->assertSame(0, $author->translations_count);
    }

    public function test_translators_are_ordered_by_stage_then_order(): void
    {
        $title = $this->title();
        $hilling = Author::create(['name' => 'Hilling', 'first_name' => 'Simone']);
        $goimard = Author::create(['name' => 'Goimard', 'first_name' => 'Jacques']);
        $durastanti = Author::create(['name' => 'Durastanti', 'first_name' => 'Pierre-Paul']);

        // « HILLING Simone & GOIMARD Jacques + DURASTANTI Pierre-Paul », relié dans le désordre
        $title->translatorAuthors()->attach($durastanti, ['stage' => 2, 'order' => 1]);
        $title->translatorAuthors()->attach($goimard, ['stage' => 1, 'order' => 2]);
        $title->translatorAuthors()->attach($hilling, ['stage' => 1, 'order' => 1]);

        $this->assertSame(
            [$hilling->id, $goimard->id, $durastanti->id],
            $title->translatorAuthors()->pluck('authors.id')->all()
        );
        $this->assertSame(2, $durastanti->translations()->first()->pivot->stage);
        $this->assertCount(0, $durastanti->titles);   // une traduction n'est pas une œuvre de l'auteur
    }

    public function test_soft_deleted_link_is_ignored(): void
    {
        $title = $this->title();
        $author = Author::create(['name' => 'Pagel', 'first_name' => 'Michel']);
        $title->translatorAuthors()->attach($author);

        DB::table('title_translator')->update(['deleted_at' => now()]);

        $this->assertCount(0, $title->translatorAuthors()->get());
        $this->assertCount(0, $author->translations()->get());
    }
}
