<?php

namespace Tests\Feature;

use App\Bdfi\AuthorCounters;
use App\Bdfi\TitleMerger;
use App\Enums\UserRole;
use App\Livewire\AuthorCountersRecount;
use App\Models\Author;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Traducteurs, étape 3 : compteurs d'œuvres et de traductions des fiches auteurs */
class AuthorCountersTest extends TestCase
{
    use RefreshDatabase;

    private function title(string $name = 'Texte'): Title
    {
        return Title::create([
            'name' => $name, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
    }

    private function author(string $name, bool $isAuthor = true): Author
    {
        $author = Author::create(['name' => $name, 'first_name' => 'Prénom']);
        if (! $isAuthor) {
            DB::table('authors')->where('id', $author->id)->update(['is_author' => false]);
        }

        return $author;
    }

    private function counts(Author $author): array
    {
        $row = DB::table('authors')->where('id', $author->id)->first();

        return [(int) $row->titles_count, (int) $row->translations_count, (bool) $row->is_author];
    }

    public function test_works_and_translations_are_counted_once_each(): void
    {
        $author = $this->author('Durastanti');
        [$a, $b, $c] = [$this->title('A'), $this->title('B'), $this->title('C')];
        $a->authors()->attach($author);
        $b->translatorAuthors()->attach($author, ['stage' => 1]);
        $b->translatorAuthors()->attach($author, ['stage' => 2]);   // traduit puis révise : une seule traduction
        $c->translatorAuthors()->attach($author, ['stage' => 2]);   // révision seule : compte comme traduction

        AuthorCounters::refresh([$author->id]);

        $this->assertSame([1, 2, true], $this->counts($author));
    }

    public function test_deleted_links_and_deleted_works_do_not_count(): void
    {
        $author = $this->author('Pagel');
        [$a, $b] = [$this->title('A'), $this->title('B')];
        $a->translatorAuthors()->attach($author);
        $b->translatorAuthors()->attach($author);
        DB::table('title_translator')->where('title_id', $a->id)->update(['deleted_at' => now()]);
        AuthorCounters::refresh([$author->id]);
        $this->assertSame([0, 1, true], $this->counts($author));

        $b->delete();   // la suppression de l'œuvre met les compteurs à jour
        $this->assertSame([0, 0, true], $this->counts($author));

        $b->restore();
        $this->assertSame([0, 1, true], $this->counts($author));
    }

    public function test_non_author_becomes_author_with_a_first_work_for_good(): void
    {
        $translator = $this->author('Hilling', isAuthor: false);
        $title = $this->title();

        $title->translatorAuthors()->attach($translator);
        AuthorCounters::refresh([$translator->id]);
        $this->assertSame([0, 1, false], $this->counts($translator));
        $this->assertSame(0, Author::authors()->whereKey($translator->id)->count());
        $this->assertSame(1, Author::translators()->whereKey($translator->id)->count());

        $title->authors()->attach($translator);
        AuthorCounters::refresh([$translator->id]);
        $this->assertSame([1, 1, true], $this->counts($translator));

        $title->authors()->detach($translator);   // définitif : reste auteur
        AuthorCounters::refresh([$translator->id]);
        $this->assertSame([0, 1, true], $this->counts($translator));
    }

    public function test_merge_moves_translators_and_recounts(): void
    {
        $author = $this->author('Goimard');
        $translator = $this->author('Collon', isAuthor: false);
        [$kept, $removed] = [$this->title('Gardé'), $this->title('Doublon')];
        $kept->authors()->attach($author);
        $removed->authors()->attach($author);
        $removed->update(['translators' => 'COLLON Prénom']);   // rattaché par son libellé
        AuthorCounters::refresh([$author->id, $translator->id]);
        $this->assertSame([2, 0, true], $this->counts($author));

        TitleMerger::merge($kept, collect([$removed]), ['translators' => 'COLLON Prénom']);

        $this->assertSame([1, 0, true], $this->counts($author));
        $this->assertSame([0, 1, false], $this->counts($translator));
        $this->assertSame([$translator->id], $kept->translatorAuthors()->pluck('authors.id')->all());
    }

    public function test_recount_tool_shows_then_fixes_differences(): void
    {
        $author = $this->author('Klein');
        $this->title()->authors()->attach($author);   // liaison écrite sans mise à jour des compteurs

        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create());
        $this->get('/admin/outils/recompter-auteurs')->assertOk()->assertSee('Analyser');

        Livewire::test(AuthorCountersRecount::class)
            ->call('analyse')
            ->assertSet('total', 1)
            ->assertSee('0 → 1')
            ->call('fix')
            ->assertSet('total', 0)
            ->assertSee('Compteurs corrigés');

        $this->assertSame([1, 0, true], $this->counts($author));
    }

    public function test_recount_tool_is_for_admins_only(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/outils/recompter-auteurs')->assertForbidden();
    }
}
