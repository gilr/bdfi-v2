<?php

namespace Tests\Feature;

use App\Enums\AuthorGender;
use Tests\TestCase;

/** Lignes naissance / décès des fiches auteur (formatAuthorDates, AuthorHelper.php) ; format de date par défaut ('abr') */
class AuthorDatesHelperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Carbon::setTestNow("2026-12-11");
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_birth_and_death_with_places(): void
    {
        $this->assertSame(
            "<br />Né le 13 nov. 1850 à Edimbourg\n<br />Décédé le 8 déc. 1894 à Upolu, îles Samoa à 44 ans\n",
            formatAuthorDates(AuthorGender::H, '1850-11-13', '1894-12-08', 'Edimbourg', 'Upolu, îles Samoa')
        );
    }

    public function test_compact_mode(): void
    {
        $this->assertSame(
            " - Née le 24 sept. 1941 à Bath (85 ans)\n",
            formatAuthorDates(AuthorGender::F, '1941-09-24', '0000-00-00', 'Bath', '', true)
        );
    }

    public function test_gender_agreement(): void
    {
        $this->assertStringContainsString('Décédée en 2011', formatAuthorDates(AuthorGender::F, null, '2011-00-00', '', ''));
        $this->assertStringContainsString('Né(e) en oct. 1945', formatAuthorDates(AuthorGender::INCONNU, '1945-10-00', null, '', ''));
        $this->assertStringContainsString('Né le', formatAuthorDates('H', '1945-10-02', null, '', ''));
    }

    public function test_place_without_date_is_shown(): void
    {
        $this->assertSame("<br />Née à Bath\n", formatAuthorDates(AuthorGender::F, '0000-00-00', '', 'Bath', '?'));
    }

    public function test_approximate_and_ancient_dates(): void
    {
        $this->assertSame(
            "<br />Né vers 293 av. J.-C. à Syracuse\n<br />Décédé vers 230 av. J.-C.\n",
            formatAuthorDates(AuthorGender::H, '-293-circa', '-230-circa', 'Syracuse', '')
        );
        $this->assertStringContainsString('Né vers 1100', formatAuthorDates(AuthorGender::H, '1100-circa', null, '', ''));
        $this->assertStringContainsString('Décédé en 17', formatAuthorDates(AuthorGender::H, null, '0017-00-00', '', ''));
    }

    public function test_nothing_known_gives_empty_string(): void
    {
        $this->assertSame('', formatAuthorDates(AuthorGender::H, null, '0000-00-00', '', '?'));
    }

    public function test_places_are_escaped_and_invalid_dates_shown_as_is(): void
    {
        $this->assertSame(
            "<br />Né le 1880-07-1O à &lt;b&gt;x&lt;/b&gt;\n",
            formatAuthorDates(AuthorGender::H, '1880-07-1O', null, '<b>x</b>', '')
        );
    }

    // ----- Âge (date du jour figée au 11 déc. 2026) -----

    public function test_current_age_of_a_living_author(): void
    {
        $this->assertSame("<br />Né le 30 mars 1963 à Simferopol (63 ans)\n",
            formatAuthorDates(AuthorGender::H, '1963-03-30', null, 'Simferopol', ''));
        // Anniversaire le jour même, et la veille
        $this->assertStringContainsString('(63 ans)', formatAuthorDates('H', '1963-12-11', null, '', ''));
        $this->assertStringContainsString('(62 ans)', formatAuthorDates('H', '1963-12-12', null, '', ''));
    }

    public function test_age_at_death_with_and_without_place(): void
    {
        $this->assertStringContainsString('Décédé le 26 déc. 2025 à Angers à 70 ans',
            formatAuthorDates('H', '1955-01-29', '2025-12-26', 'Avrillé', 'Angers'));
        $this->assertStringContainsString('Décédé le 26 déc. 2025 à 70 ans',
            formatAuthorDates('H', '1955-01-29', '2025-12-26', '', ''));
        // Décédé : plus d'âge actuel sur la ligne de naissance, même avec seulement un lieu de décès
        $this->assertStringNotContainsString('(', formatAuthorDates('H', '1955-01-29', '2025-12-26', '', ''));
        $this->assertSame("<br />Né le 29 janv. 1955\n<br />Décédé à Angers\n",
            formatAuthorDates('H', '1955-01-29', null, '', 'Angers'));
    }

    public function test_partial_dates_give_two_possible_ages(): void
    {
        $this->assertStringContainsString('Né en 1963 (62 ou 63 ans)', formatAuthorDates('H', '1963-00-00', null, '', ''));
        $this->assertStringContainsString('Né en mars 1963 (63 ans)', formatAuthorDates('H', '1963-03-00', null, '', ''));
        $this->assertStringContainsString('Décédé en 2025 à 69 ou 70 ans', formatAuthorDates('H', '1955-06-15', '2025-00-00', '', ''));
        // Deux dates à l'année seule : 69 ou 70 ans seulement
        $this->assertStringContainsString('Décédé en 2025 à 69 ou 70 ans', formatAuthorDates('H', '1955-00-00', '2025-00-00', '', ''));
    }

    public function test_no_age_when_it_cannot_be_trusted(): void
    {
        foreach ([
            ['1850-11-13', null],            // sans décès connu mais plus de 100 ans : sans doute décédé
            ['1100-circa', null],            // date approximative
            ['-293-circa', '-230-circa'],    // avant J.-C.
            ['1880-07-1O', null],            // date mal saisie
            ['1963-02-30', null],            // date impossible
            ['0000-00-00', '2025-12-26'],    // naissance inconnue
            ['2030-01-01', null],            // naissance dans le futur
        ] as [$birth, $death]) {
            $this->assertStringNotContainsString(' an', formatAuthorDates('H', $birth, $death, '', ''), "$birth / $death");
        }
    }

    public function test_one_year_old_is_singular(): void
    {
        $this->assertSame('1 an', formatAuthorAge('2025-06-01', null));
        $this->assertSame('0 ou 1 an', formatAuthorAge('2025-00-00', null));
    }
}
