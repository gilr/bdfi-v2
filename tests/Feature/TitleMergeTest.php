<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\TitleMerge;
use App\Models\Author;
use App\Models\Cycle;
use App\Models\Publication;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Fusion de textes en doublon */
class TitleMergeTest extends TestCase
{
    use RefreshDatabase;

    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->author = Author::create(['name' => 'Bloch', 'first_name' => 'Robert']);
    }

    private function title(string $name, array $extra = []): Title
    {
        $title = Title::create($extra + [
            'name' => $name, 'type' => 'shortstory', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
        $title->authors()->attach($this->author->id);

        return $title;
    }

    private function publication(string $name, Title ...$titles): Publication
    {
        $publication = Publication::create([
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '1961-00-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
        foreach ($titles as $i => $title) {
            $publication->titles()->attach($title->id, ['level' => 0, 'order' => $i + 1]);
        }

        return $publication;
    }

    private function asRole(UserRole $role)
    {
        return Livewire::actingAs(User::factory()->role($role)->create());
    }

    public function test_everything_is_moved_to_the_kept_text_and_the_others_are_trashed(): void
    {
        $kept = $this->title("A l'aube du grand soir", ['copyright_fr' => '1984-05-00', 'translators' => 'IZABELLE P.-J.']);
        $removed = $this->title("A l'aube du grand soir", ['copyright_fr' => '1961-00-00', 'translators' => 'IZABELLE P.J.', 'synopsis' => 'Le synopsis']);
        $other = Author::create(['name' => 'Second', 'first_name' => 'Auteur']);
        $removed->authors()->attach($other->id);

        $alone = $this->publication('Recueil 1961', $removed);
        $both = $this->publication('Recueil commun', $kept, $removed);
        $cycle = Cycle::create(['name' => 'Le Cycle', 'type' => 'cycle', 'quality' => 'vide']);
        $cycle->titles()->attach($removed->id, ['number' => '1', 'order' => 1]);
        $variant = $this->title('Daybreak', ['parent_id' => $removed->id, 'variant_type' => 'titre']);
        $awardId = DB::table('awards')->insertGetId(['name' => 'Prix', 'slug' => 'prix', 'year_start' => '1950', 'given_for' => 'textes', 'information' => '']);
        $categoryId = DB::table('award_categories')->insertGetId(['name' => 'Nouvelle', 'slug' => 'nouvelle', 'award_id' => $awardId, 'internal_order' => 1, 'type' => 'texte', 'genre' => 'sf', 'subgenre' => 'sf']);
        $winnerId = DB::table('award_winners')->insertGetId(['year' => 1959, 'award_category_id' => $categoryId, 'position' => 1, 'title_id' => $removed->id]);

        $this->asRole(UserRole::ADMIN)
            ->withQueryParams(['titres' => "{$removed->id},{$kept->id}"])
            ->test(TitleMerge::class)
            ->call('keep', $kept->id)
            ->assertSet('chosen.copyright_fr', '1961-00-00')        // date fr la plus ancienne par défaut
            ->assertSet('chosen.translators', 'IZABELLE P.-J.')     // valeur du texte conservé par défaut
            ->assertSet('chosen.synopsis', 'Le synopsis')           // complétée depuis le texte supprimé
            ->call('merge')
            ->assertSee('Fusion effectuée');

        $kept->refresh();
        $this->assertSame('1961-00-00', $kept->copyright_fr);
        $this->assertSame('IZABELLE P.-J.', $kept->translators);
        $this->assertSame('Le synopsis', $kept->synopsis);

        $removed = Title::withTrashed()->find($removed->id);
        $this->assertTrue($removed->trashed());
        $this->assertSame($kept->id, (int) $removed->merged_into_id);

        // Sommaires : déplacé, ou retiré si le texte conservé y figure déjà
        $this->assertEqualsCanonicalizing([$alone->id, $both->id], $kept->publications()->pluck('publications.id')->all());
        $this->assertSame(1, $both->titles()->count());
        $this->assertEqualsCanonicalizing([$this->author->id, $other->id], $kept->authors()->pluck('authors.id')->all());
        $this->assertSame([$cycle->id], $kept->cycles()->pluck('cycles.id')->all());
        $this->assertSame($kept->id, (int) DB::table('award_winners')->where('id', $winnerId)->value('title_id'));
        $this->assertSame($kept->id, (int) $variant->fresh()->parent_id);
    }

    public function test_the_kept_text_takes_the_place_of_its_removed_parent(): void
    {
        $parent = $this->title('Le Crâne');
        $kept = $this->title('Le Crâne', ['parent_id' => $parent->id, 'variant_type' => 'signature']);
        $sibling = $this->title('Un crâne', ['parent_id' => $parent->id, 'variant_type' => 'titre']);

        $this->asRole(UserRole::SYSADMIN)
            ->withQueryParams(['titres' => "{$parent->id},{$kept->id}"])
            ->test(TitleMerge::class)
            ->call('keep', $kept->id)
            ->call('merge');

        $kept->refresh();
        $this->assertNull($kept->parent_id);
        $this->assertSame('premier', $kept->getRawOriginal('variant_type'));
        $this->assertSame($kept->id, (int) $sibling->fresh()->parent_id);
    }

    public function test_only_administrators_can_merge(): void
    {
        $a = $this->title('Sovok');
        $b = $this->title('Sovok');

        $this->asRole(UserRole::MEMBER)
            ->withQueryParams(['titres' => "{$a->id},{$b->id}"])
            ->test(TitleMerge::class)
            ->assertSee('Réservé aux administrateurs')
            ->call('merge')
            ->assertForbidden();

        $this->assertFalse($b->fresh()->trashed());
    }

    public function test_the_url_of_a_merged_text_redirects_to_the_kept_one(): void
    {
        $kept = $this->title('Sovok');
        $removed = $this->title('Sovok');
        $removed->forceFill(['merged_into_id' => $kept->id])->save();
        $removed->delete();

        $this->get("/oeuvres/{$removed->slug}")->assertStatus(301)->assertRedirect("/oeuvres/{$kept->slug}");
    }

    public function test_the_duplicates_report_links_to_the_merge_form(): void
    {
        $a = $this->title('Sovok');
        $b = $this->title('Sovok');
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/doublons-textes')
            ->assertSee("/admin/formulaires/fusionner-textes?titres={$a->id},{$b->id}", false);
        $this->get("/admin/formulaires/fusionner-textes?titres={$a->id},{$b->id}")->assertOk()->assertSee('Sovok');
    }
}
