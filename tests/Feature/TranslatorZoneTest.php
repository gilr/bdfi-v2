<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Zone traducteurs : mêmes fiches que la zone auteurs, mais index, recherche et fil d'Ariane qui restent dans la zone */
class TranslatorZoneTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private Author $writer;

    private Author $both;

    private Author $translator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->country = Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        $this->writer = $this->author('Zelazny', 'Roger');
        $this->both = $this->author('Zeldouble', 'Claude');
        $this->translator = $this->author('Zeltrad', 'Anne');
        $this->title('Son roman', by: $this->both);
        $this->title('Traduit à deux', 'ZELDOUBLE Claude & ZELTRAD Anne', $this->writer);
    }

    private function author(string $name, string $firstName): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'nom_bdfi' => mb_strtoupper($name) . " $firstName",
            'country_id' => $this->country->id, 'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide']);
    }

    private function title(string $name, ?string $translators = null, ?Author $by = null): Title
    {
        $title = Title::create([
            'name' => $name, 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $translators, 'copyright' => '1974',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu', 'is_novelization' => 'non',
        ]);
        if ($by) {
            $title->authors()->attach($by);
        }

        return $title;
    }

    public function test_lists_only_have_translators_and_stay_in_the_zone(): void
    {
        foreach (['/traducteurs', '/traducteurs/index/z', '/traducteurs/search?s=Zel', '/traducteurs/search?s=Zel&o=on', '/traducteurs/Zel'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee("href='/traducteurs/{$this->both->slug}'", false)
                ->assertSee("href='/traducteurs/{$this->translator->slug}'", false)
                ->assertDontSee('Zelazny')
                ->assertSee('action="' . route('traducteurs.search') . '"', false)
                ->assertDontSee('opt-traductions', false);
        }
    }

    public function test_record_stays_in_the_zone(): void
    {
        $this->get("/traducteurs/{$this->both->slug}")->assertOk()
            ->assertSee('href="/traducteurs">Traducteurs</a>', false)
            ->assertSee("href='/traducteurs/index/a'", false)
            ->assertSee('action="' . route('traducteurs.search') . '"', false)
            ->assertSee('<link rel="canonical" href="' . url("/auteurs/{$this->both->slug}") . '">', false)
            // Traductions avant la bibliographie ; cotraducteur dans la zone, auteur de l'œuvre chez les auteurs
            ->assertSeeInOrder(['<span>Traductions</span>', 'Traduit à deux', '<span>Bibliographie</span>', 'Son roman'], false)
            ->assertSee("/traducteurs/{$this->translator->slug}", false)
            ->assertSee("/auteurs/{$this->writer->slug}", false);
    }

    public function test_authors_zone_is_unchanged(): void
    {
        $this->get("/auteurs/{$this->both->slug}")->assertOk()
            ->assertSeeInOrder(['<span>Bibliographie</span>', 'Son roman', '<span>Traductions</span>', 'Traduit à deux'], false)
            ->assertSee("/auteurs/{$this->translator->slug}", false)
            ->assertDontSee('/traducteurs', false)
            ->assertDontSee('rel="canonical"', false);
        // Accueil des auteurs : un lien vers la zone, pour ceux qui ne l'ont pas au menu
        $this->get('/auteurs')->assertOk()->assertSee("href='/traducteurs'>la zone traducteurs</a>", false);
    }

    public function test_menu_entry_follows_the_preference(): void
    {
        $entry = '<a href="/traducteurs" class="h-12';
        $this->get('/auteurs')->assertOk()->assertDontSee($entry, false);

        $user = User::factory()->create(['with_icons' => true]);
        $this->actingAs($user);
        $this->assertFalse($user->fresh()->with_translators);
        $this->get('/auteurs')->assertDontSee($entry, false);

        $this->post('/user/preferences', ['icon' => 'on', 'tra' => 'on'])->assertOk()->assertSee('name="tra" class="rounded-sm" checked', false);
        $this->assertTrue($user->fresh()->with_translators);
        $this->get('/auteurs')->assertSeeInOrder(['/img/auteur.png', $entry, '/img/auteur2.png', 'Publications'], false)
            ->assertDontSee('la zone traducteurs</a>', false);

        $this->post('/user/preferences', ['icon' => 'on'])->assertOk()->assertDontSee('name="tra" class="rounded-sm" checked', false);
        $this->assertFalse($user->fresh()->with_translators);
        $this->get('/auteurs')->assertDontSee($entry, false)->assertSee('la zone traducteurs</a>', false);
        $this->get('/traducteurs')->assertOk();
    }

    public function test_translations_tab_is_open_in_the_zone(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->title("Texte $i", 'ZELDOUBLE Claude');
        }
        $checked = function (string $zone): array {
            preg_match_all('/<input class=\'rad\'[^>]*\bchecked\b[^>]*id="(tab\d)"/', $this->get("/$zone/{$this->both->slug}")->assertOk()->getContent(), $m);

            return $m[1];
        };
        $this->assertSame(['tab4'], $checked('traducteurs'));
        $this->assertSame(['tab1'], $checked('auteurs'));
    }

    public function test_person_without_translation_goes_to_the_author_page(): void
    {
        $this->get("/traducteurs/{$this->writer->slug}")->assertRedirect("/auteurs/{$this->writer->slug}");
    }

    public function test_signatures_keep_the_zone_when_they_translate(): void
    {
        $main = $this->author('Demuth', 'Michel');
        $signature = $this->author('Ferrer', 'Jean-Michel');
        $silent = $this->author('Muet', 'Paul');
        $main->signatures()->attach([$signature->id, $silent->id]);
        $this->title('Un texte', 'FERRER Jean-Michel');

        // Traductions sous sa seule signature : la fiche principale existe aussi dans la zone
        $this->get("/traducteurs/{$main->slug}")->assertOk()->assertSee('Un texte')
            ->assertSee("href='/traducteurs/{$signature->slug}'", false)
            ->assertSee("href='/auteurs/{$silent->slug}'", false);
        $this->get("/traducteurs/{$signature->slug}")->assertOk()->assertSee("href='/traducteurs/{$main->slug}'", false);
    }

    public function test_incomplete_or_unknown_addresses_stay_in_the_zone(): void
    {
        $this->get('/traducteurs/Zeltrad')->assertRedirect("/traducteurs/{$this->translator->slug}");
        $this->get('/traducteurs/z')->assertRedirect('/traducteurs/index/z');
        $this->get('/traducteurs/introuvable')->assertRedirect('/traducteurs');
        $this->get('/traducteurs/index/12')->assertRedirect('/traducteurs');
        $this->get('/auteurs/introuvable')->assertRedirect('/auteurs');
    }
}
