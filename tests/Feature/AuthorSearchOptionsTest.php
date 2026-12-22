<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Traducteurs, étape 8 : cases « Œuvres » et « Traductions » de la recherche auteur, et badge */
class AuthorSearchOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $country = Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);

        // Trois « Zel » : auteur seul, auteur et traducteur, traductrice seule
        foreach ([['Zelazny', true, 0, 'H'], ['Zeldouble', true, 3, 'H'], ['Zeltrad', false, 1, 'F']] as [$name, $isAuthor, $translations, $gender]) {
            $author = Author::create(['name' => $name, 'first_name' => 'Claude', 'country_id' => $country->id, 'alt_names' => "Pseudo$name",
                'is_visible' => true, 'is_pseudonym' => false, 'gender' => $gender, 'quality' => 'vide']);
            DB::table('authors')->where('id', $author->id)->update(['is_author' => $isAuthor, 'translations_count' => $translations]);
        }
    }

    /** @return string[] noms trouvés */
    private function found(string $query): array
    {
        $html = $this->get('/auteurs/search?' . $query)->assertOk()->getContent();
        preg_match_all("/title='(Zel\w+), Claude'/", $html, $m);

        return $m[1];
    }

    private function checkedBoxes(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return array_values(array_filter(['o', 't'], fn ($name) => preg_match('/name="' . $name . '"\s+checked/', $html) === 1));
    }

    public function test_boxes_choose_authors_translators_or_both(): void
    {
        $this->assertSame(['Zelazny', 'Zeldouble'], $this->found('s=Zel&o=on'));
        $this->assertSame(['Zeldouble', 'Zeltrad'], $this->found('s=Zel&t=on'));
        $this->assertSame(['Zelazny', 'Zeldouble', 'Zeltrad'], $this->found('s=Zel&o=on&t=on'));
        // Aucune case : barre d'index, anciennes adresses
        $this->assertSame(['Zelazny', 'Zeldouble'], $this->found('s=Zel'));
    }

    public function test_boxes_still_apply_to_the_extended_search(): void
    {
        $this->assertSame([], $this->found('s=PseudoZel&t=on'));
        $this->assertSame(['Zeldouble', 'Zeltrad'], $this->found('s=PseudoZel&m=on&t=on'));
        $this->assertSame(['Zelazny', 'Zeldouble'], $this->found('s=PseudoZel&m=on'));
    }

    public function test_boxes_keep_their_state(): void
    {
        $this->assertSame(['o'], $this->checkedBoxes('/auteurs'));
        $this->assertSame(['o'], $this->checkedBoxes('/auteurs/search?s=Zel'));
        $this->assertSame(['t'], $this->checkedBoxes('/auteurs/search?s=Zel&t=on'));
        $this->assertSame(['o', 't'], $this->checkedBoxes('/auteurs/search?s=Zel&o=on&t=on'));
        // Page de choix d'une adresse /auteurs/{extrait}
        $this->assertSame(['o'], $this->checkedBoxes('/auteurs/Zel'));
    }

    public function test_badge_marks_translators(): void
    {
        $this->get('/auteurs/search?s=Zelazny')->assertDontSee('>traducteur<', false);
        $this->get('/auteurs/search?s=Zeldouble')->assertSee('>traducteur<', false)->assertSee('3 traductions');
        $this->get('/auteurs/search?s=Zeltrad&t=on')->assertSee('>traductrice<', false);
    }

    public function test_other_searches_have_no_such_boxes(): void
    {
        foreach (['/oeuvres', '/oeuvres/search?s=Zel', '/editeurs/search?s=Zel'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('opt-traductions', false);
        }
    }
}
