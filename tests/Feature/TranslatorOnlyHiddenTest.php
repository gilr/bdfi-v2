<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AuthorSearch;
use App\Models\Author;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Traducteurs, étape 4 : une fiche « non auteur » (traducteur seul) n'apparaît pas dans les pages
 * qui listent les auteurs, mais reste accessible par son adresse et dans les recherches d'administration.
 */
class TranslatorOnlyHiddenTest extends TestCase
{
    use RefreshDatabase;

    private Author $writer;
    private Author $translator;

    protected function setUp(): void
    {
        parent::setUp();
        $country = Country::create(['name' => 'France', 'nationality' => 'française', 'code' => 'FR', 'internal_order' => 1]);
        $today = '1950' . date('-m-d');
        $attributes = ['country_id' => $country->id, 'birth_date' => $today,
            'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide'];

        $this->writer = Author::create(['name' => 'Zelazny', 'first_name' => 'Roger'] + $attributes);
        $this->translator = Author::create(['name' => 'Zeltrad', 'first_name' => 'Jeanne'] + $attributes);
        DB::table('authors')->where('id', $this->translator->id)->update(['is_author' => false]);
    }

    public function test_translator_only_is_absent_from_author_lists(): void
    {
        foreach (['/auteurs', '/auteurs/index/z', '/auteurs/pays/France', '/auteurs/search?s=Zel', '/'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Zelazny')
                ->assertDontSee('Zeltrad');
        }
    }

    public function test_name_pattern_finds_only_the_author(): void
    {
        // Un seul résultat parmi les auteurs : redirection directe vers sa fiche
        $this->get('/auteurs/Zel')->assertRedirect('auteurs/' . $this->writer->slug);
    }

    public function test_translator_page_stays_reachable(): void
    {
        $this->get('/auteurs/' . $this->translator->slug)->assertOk()->assertSee('Zeltrad');
    }

    public function test_admin_author_search_shows_translators_marked(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        Livewire::test(AuthorSearch::class)
            ->set('showModal', true)
            ->set('search', 'Zel')
            ->assertSee('Zelazny')
            ->assertSee('Zeltrad')
            ->assertSee('(traducteur)');
    }
}
