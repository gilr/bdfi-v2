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
        foreach (['Philippe Caza', '?', '(c)Getty Images', '(c)AOL Time Warner Company', 'Daylon & Lasth', 'Atelier BCG', 'FBDO',
            'J. J. Vincent', 'Frank R. Paul', '? & Manchu', null, ''] as $cover) {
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
        $this->publication('Robert Swain Gifford & Julia', 'n Portch & John Shaw          Harry Clarke');

        $this->assertEqualsCanonicalizing([
            'Luká Lancko',
            'Martin Llado & Mark Owen',
            '(c)Fotolia.com & Arcangel Images',
            'couverture : Philippe Caza',
            'couverture : Robert Swain Gifford & Julian Portch & John Shaw ; intérieur : Harry Clarke',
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

    public function test_separators_and_unknowns(): void
    {
        $this->publication('Henry Clarke, Gustave Doré et Paul Jamin');
        $this->publication('Noémie Chevalier / Shutterstock');
        $this->publication('--- anonyme');
        $this->publication('n.c.');
        $this->publication('? Getty Images');

        $this->assertSame(['Henry Clarke, Gustave Doré et Paul Jamin' => 'Henry Clarke & Gustave Doré & Paul Jamin'], $this->rows('separators'));
        $this->assertSame(['Noémie Chevalier / Shutterstock' => null], $this->rows('ambiguous'));
        $this->assertEquals(['--- anonyme' => '?', 'n.c.' => '?', '? Getty Images' => null], $this->rows('unknown'));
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
        $this->assertSame([['(c)Fotolia', 'Fotolia.com']], array_map(fn ($r) => array_column($r['spellings'], 'text'), $report['variants']));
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
