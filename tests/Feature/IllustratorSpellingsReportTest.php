<?php

namespace Tests\Feature;

use App\Bdfi\Reports\IllustratorSpellings;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapport des écritures d'illustrateurs à corriger (publications.cover et publications.illustrators) */
class IllustratorSpellingsReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create());
    }

    private function publication(?string $cover, ?string $illustrators = 'n/a'): Publication
    {
        return Publication::factory()->create(['cover' => $cover, 'illustrators' => $illustrators]);
    }

    /** @return array<string, ?string> texte => proposition */
    private function rows(string $section): array
    {
        return array_column(IllustratorSpellings::report()[$section], 'proposal', 'text');
    }

    public function test_right_spellings_are_not_reported(): void
    {
        foreach (['Philippe Caza', '?', '© Getty Images', '© AOL Time Warner Company', 'Daylon et Lasth', 'Henry Clarke, Gustave Doré et Paul Jamin',
            '© Mark Owen / Arcangel Images', 'Charles L. Webstee & Co.', 'Atelier BCG', 'FBDO',
            'J. J. Vincent', 'Frank R. Paul', '? et Manchu', null, ''] as $cover) {
            $this->publication($cover);
        }
        $this->publication('?', "d'Arcos");

        $this->assertSame([], array_filter(IllustratorSpellings::report()));
        $this->get('/admin/rapports/illustrateurs-ecritures')->assertOk()->assertSee('Aucune écriture à corriger');
        $this->get('/admin/rapports')->assertOk()->assertSee('rapports/illustrateurs-ecritures', false);
    }

    public function test_damaged_texts_are_rebuilt_and_not_analysed_further(): void
    {
        $this->publication('Luk&#225; Lancko');
        $this->publication('Martin Llado &_Mark Owen');
        $this->publication('(c)Fotolia,com & Arcangel Images');
        $this->publication('Philippe Caza              N', '');
        $this->publication('Billelis / Delphine Guéchot _N', '');
        $this->publication('Vanité au cadran solaire (dé', 'tail) Giraudon    N');
        $this->publication('Robert Swain Gifford & Julia', 'n Portch & John Shaw          Harry Clarke');
        $this->publication('Stephen R. Bissette & Cayeta', 'no Garza Jr');
        $this->publication('Gordon Frederick & W.J. Henn', 'essy Gordon Frederick & W.J. Hennessy');
        $this->publication('Philippe Druillet', 'N');

        $this->assertEqualsCanonicalizing([
            'Luká Lancko',
            'Martin Llado et Mark Owen',
            '© Fotolia.com et Arcangel Images',
            'couverture : Philippe Caza ; intérieur : n/a',
            'couverture : Billelis / Delphine Guéchot ; intérieur : n/a',
            'couverture : Vanité au cadran solaire (détail) Giraudon ; intérieur : n/a',
            'couverture : Robert Swain Gifford, Julian Portch et John Shaw ; intérieur : Harry Clarke',
            'couverture : Stephen R. Bissette et Cayetano Garza Jr ; intérieur : ?',
            'couverture : Gordon Frederick et W.J. Hennessy ; intérieur : Gordon Frederick et W.J. Hennessy',
            'n/a',
        ], array_values($this->rows('damaged')));
        $this->assertCount(1, array_filter(IllustratorSpellings::report()));
    }

    public function test_inverted_names_take_the_spelling_used_elsewhere(): void
    {
        $this->publication('COHEN Phil');
        $this->publication('McCLUSKEY Gary');
        $this->publication('LEVESQUE François');
        $this->publication('François Lévesque');

        $this->assertSame(['COHEN Phil' => 'Phil Cohen', 'LEVESQUE François' => 'François Lévesque', 'McCLUSKEY Gary' => 'Gary McCluskey'], $this->rows('inverted'));
        $this->assertSame([], $this->rows('variants'));
    }

    public function test_separators_copyright_and_unknowns(): void
    {
        foreach (['Henry Clarke ; Gustave Doré & Paul Jamin', 'Daylon & Lasth', 'Harper & Brothers, Publishers', 'Détail miniature, ca 1412',
            'Noémie Chevalier / Shutterstock', '(c)Mark Owen / Arcangel Images', '? Joubert / BSIP', '(c)Shutterstock + Anne-Claire Payet',
            '(c)Corbis', '--- anonyme', 'n.c.', 'Anonyme XVIème', '? Divers', '? Getty Images', 'Dalziel ?'] as $cover) {
            $this->publication($cover);
        }

        $this->assertEquals([
            'Henry Clarke ; Gustave Doré & Paul Jamin' => 'Henry Clarke, Gustave Doré et Paul Jamin',
            'Daylon & Lasth' => 'Daylon et Lasth',
            'Harper & Brothers, Publishers' => null,
            'Détail miniature, ca 1412' => null,
        ], $this->rows('separators'));
        $this->assertEquals([
            'Noémie Chevalier / Shutterstock' => null,
            '(c)Mark Owen / Arcangel Images' => '© Mark Owen / Arcangel Images',
            '? Joubert / BSIP' => '© Joubert / BSIP',
            '(c)Shutterstock + Anne-Claire Payet' => '© Shutterstock + Anne-Claire Payet',
        ], $this->rows('ambiguous'));
        $this->assertSame(['(c)Corbis' => '© Corbis'], $this->rows('copyright'));
        $this->assertEquals(['--- anonyme' => '?', 'n.c.' => '?', 'Anonyme XVIème' => null, '? Divers' => '?',
            '? Getty Images' => '© Getty Images', 'Dalziel ?' => null], $this->rows('unknown'));
    }

    /** Applique la correction $value de la ligne $text */
    private function fix(string $section, string $text, string $value): \Illuminate\Testing\TestResponse
    {
        foreach (IllustratorSpellings::report()[$section] as $row) {
            foreach ($row['text'] === $text ? $row['choices'] : [] as $choice) {
                if ($choice['value'] === $value) {
                    return $this->post('/admin/rapports/illustrateurs-ecritures/corriger', ['correction' => $choice['token']]);
                }
            }
        }
        $this->fail("Pas de correction « $value » pour « $text »");
    }

    /** @return array{0: ?string, 1: ?string} */
    private function fields(Publication $publication): array
    {
        return array_values($publication->refresh()->only(['cover', 'illustrators']));
    }

    public function test_fix_buttons_apply_the_proposal(): void
    {
        $cut = $this->publication('Robert Swain Gifford & Julia', 'n Portch          Harry Clarke');
        $marked = $this->publication('Philippe Caza              N', '');
        $lone = $this->publication('Philippe Druillet', 'N');
        $inverted = $this->publication('COHEN Phil & Manchu', 'COHEN Phil');
        $agency = $this->publication('? Getty Images', '?');
        $other = $this->publication('Siudmak', '?');

        $this->fix('damaged', 'Robert Swain Gifford & Julia | n Portch          Harry Clarke',
            'couverture : Robert Swain Gifford et Julian Portch ; intérieur : Harry Clarke')
            ->assertRedirect('/admin/rapports/illustrateurs-ecritures#damaged')->assertSessionHas('status');
        $this->fix('damaged', 'Philippe Caza              N', 'couverture : Philippe Caza ; intérieur : n/a');
        $this->fix('damaged', 'N', 'n/a');
        $this->fix('inverted', 'COHEN Phil', 'Phil Cohen');
        $this->fix('unknown', '? Getty Images', '© Getty Images');

        $this->assertSame(['Robert Swain Gifford et Julian Portch', 'Harry Clarke'], $this->fields($cut));
        $this->assertSame(['Philippe Caza', 'n/a'], $this->fields($marked));
        $this->assertSame(['Philippe Druillet', 'n/a'], $this->fields($lone));
        $this->assertSame(['Phil Cohen & Manchu', 'Phil Cohen'], $this->fields($inverted));
        $this->assertSame(['© Getty Images', '?'], $this->fields($agency));
        $this->assertSame(['Siudmak', '?'], $this->fields($other));
        $this->assertSame('COHEN Phil', $inverted->revisionHistory()->where('key', 'illustrators')->first()->old_value);
        $this->get('/admin/rapports/illustrateurs-ecritures')->assertOk()->assertSee('modifier');
    }

    public function test_two_choices_keep_either_spelling(): void
    {
        $right = $this->publication('Guillaume Sorel');
        $typo = $this->publication('Guillaume Sorrel et Manchu');
        $agency = $this->publication('(c)Fotolia');
        $bare = $this->publication('Fotolia.com');
        $this->publication('(c)Fotolia');

        $this->get('/admin/rapports/illustrateurs-ecritures')->assertSee('garder cette écriture')
            ->assertSee(trim((string) \Illuminate\Support\Js::from('Remplacer « Guillaume Sorrel » par « Guillaume Sorel » dans 1 publication(s) ?')), false);
        $this->fix('lookalikes', 'Guillaume Sorel', 'Guillaume Sorel');
        $this->fix('variants', '© Fotolia', 'Fotolia.com');

        $this->assertSame('Guillaume Sorel', $this->fields($right)[0]);
        $this->assertSame('Guillaume Sorel et Manchu', $this->fields($typo)[0]);
        $this->assertSame('Fotolia.com', $this->fields($agency)[0]);
        $this->assertSame('Fotolia.com', $this->fields($bare)[0]);
    }

    public function test_fix_needs_a_member_and_a_current_case(): void
    {
        $publication = $this->publication('COHEN Phil');
        $token = IllustratorSpellings::report()['inverted'][0]['choices'][0]['token'];
        $post = fn () => $this->post('/admin/rapports/illustrateurs-ecritures/corriger', ['correction' => $token]);

        $this->actingAs(User::factory()->role(UserRole::PROPONENT)->create());
        $post()->assertForbidden();
        $this->assertSame('COHEN Phil', $this->fields($publication)[0]);

        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $post()->assertSessionHas('status');
        $post()->assertSessionHas('error');
        $this->assertSame('Phil Cohen', $this->fields($publication)[0]);
    }

    public function test_variants_and_lookalikes(): void
    {
        $this->publication('Fotolia.com');
        $this->publication('(c)Fotolia');
        $this->publication('(c)Fotolia');
        $this->publication('Guillaume Sorel');
        $typo = $this->publication('Guillaume Sorrel');
        $this->publication('Guillaume Sorel')->delete();

        $report = IllustratorSpellings::report();
        $this->assertSame([['© Fotolia', 'Fotolia.com']], array_map(fn ($r) => array_column($r['spellings'], 'text'), $report['variants']));
        $this->assertSame([['Guillaume Sorel', 'Guillaume Sorrel']], array_map(fn ($r) => array_column($r['spellings'], 'text'), $report['lookalikes']));
        $this->assertCount(1, $report['lookalikes'][0]['spellings'][0]['ids']);
        $this->get('/admin/rapports/illustrateurs-ecritures')->assertOk()
            ->assertSee('/admin/formulaires/modifier-publication?id=' . $typo->id, false);
    }

    public function test_contributor_reads_without_edit_links(): void
    {
        $publication = $this->publication('COHEN Phil');
        $this->actingAs(User::factory()->role(UserRole::PROPONENT)->create());

        $this->get('/admin/rapports/illustrateurs-ecritures')->assertOk()->assertSee('Phil Cohen')->assertSee($publication->name)
            ->assertDontSee('modifier-publication?id=', false);
    }
}
