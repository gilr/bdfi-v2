<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapport des variantes potentiellement manquantes (le classement des paires est testé dans TitleDuplicatesTest) */
class MissingVariantsTest extends TestCase
{
    use RefreshDatabase;

    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->author = Author::create(['name' => 'Bloch', 'first_name' => 'Robert']);
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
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

    public function test_variants_are_listed_with_their_differences_and_links(): void
    {
        $a = $this->title('A chacun son hobby', ['title_vo' => 'Man With a Hobby', 'copyright' => '1957', 'translators' => 'DEMUTH Michel']);
        $b = $this->title('A chacun son hobby', ['title_vo' => 'Man With a Hobby', 'copyright' => '1957', 'translators' => 'DEUTSCH Michel']);

        $this->get('/admin/rapports/variantes-manquantes')
            ->assertOk()
            ->assertSee('Variantes probables : 1 groupe(s)')
            ->assertSee('traducteur')
            ->assertSee("/admin/formulaires/gerer-variantes?titre={$a->id}", false)
            ->assertSee("/admin/formulaires/gerer-variantes?titre={$a->id}&amp;proposes={$b->id}", false);
    }

    public function test_duplicates_are_left_to_the_duplicates_report(): void
    {
        $this->title('Sovok');
        $this->title('Sovok');

        $this->get('/admin/rapports/variantes-manquantes')
            ->assertOk()
            ->assertSee('Variantes probables : 0 groupe(s)')
            ->assertSee('rapport des doublons');
    }

    public function test_a_different_vo_date_alone_is_listed_apart(): void
    {
        $this->title('La Roue brisée', ['title_vo' => 'The Broken Wheel', 'copyright' => '1990', 'translators' => 'PAGEL Michel']);
        $this->title('La Roue brisée', ['title_vo' => 'The Broken Wheel', 'copyright' => '2013', 'translators' => 'PAGEL Michel']);

        $this->get('/admin/rapports/variantes-manquantes')
            ->assertOk()
            ->assertSee('Variantes probables : 0 groupe(s)')
            ->assertSee('Seule la date VO diffère : 1 groupe(s)');
    }
}
