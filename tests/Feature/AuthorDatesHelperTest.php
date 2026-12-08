<?php

namespace Tests\Feature;

use App\Enums\AuthorGender;
use Tests\TestCase;

/** Lignes naissance / décès des fiches auteur (formatAuthorDates, AuthorHelper.php) ; format de date par défaut ('abr') */
class AuthorDatesHelperTest extends TestCase
{
    public function test_birth_and_death_with_places(): void
    {
        $this->assertSame(
            "<br />Né le 13 nov. 1850 à Edimbourg\n<br />Décédé le 8 déc. 1894 à Upolu, îles Samoa\n",
            formatAuthorDates(AuthorGender::H, '1850-11-13', '1894-12-08', 'Edimbourg', 'Upolu, îles Samoa')
        );
    }

    public function test_compact_mode(): void
    {
        $this->assertSame(
            " - Née le 24 sept. 1941 à Bath\n",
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
}
