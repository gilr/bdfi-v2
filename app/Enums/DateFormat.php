<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Format d'affichage des dates choisi par l'utilisateur dans ses préférences (users.format_date).
 * Les dates sont stockées au format étendu BDFI aaaa-mm-jj (aaaa-T3-00, aaaa-00-00, aaaa-circa...).
 */
enum DateFormat: string implements HasLabel
{
    case ABREGE   = 'abr';
    case CLAIR    = 'clair';
    case FR       = 'fr';
    case UNIFORME = 'fru';
    case INTERNE  = 'db';

    /** Format utilisé pour les visiteurs non connectés et en l'absence de préférence */
    public static function default(): self
    {
        return self::ABREGE;
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::ABREGE   => 'Clair abrégé',
            self::CLAIR    => 'Clair complet',
            self::FR       => 'Abrégé',
            self::UNIFORME => 'Abrégé uniforme',
            self::INTERNE  => 'Interne',
        };
    }

    /** Gabarit affiché dans les préférences */
    public function pattern(): string
    {
        return match ($this) {
            self::ABREGE   => 'JJ mmmm AAAA',
            self::CLAIR    => 'JJ mmmmmm AAAA',
            self::FR       => 'J/M/AAAA',
            self::UNIFORME => 'JJ/MM/AAAA',
            self::INTERNE  => 'AAAA-MM-JJ',
        };
    }

    /** Exemples affichés dans les préférences : le premier toujours, les autres sur grand écran */
    public function examples(): array
    {
        return match ($this) {
            self::ABREGE   => ['6 sept. 1987', 'août 2012', '1er trim. 2022', 'c. 1570', 'c. 200 av. J.-C.'],
            self::CLAIR    => ['6 septembre 1987', 'août 2012', '1er trimestre 2022', 'circa 1570', 'circa 200 avant J.-C.'],
            self::FR       => ['6/9/1987', '8/2012', 'T1/2022', 'c. 1570', 'c. 200 av. J.-C.'],
            self::UNIFORME => ['06/09/1987', '08/2012', 'T1/2022', 'circa 1570', 'circa 200 av. J.-C.'],
            self::INTERNE  => ['1987-09-06', '2012-08-00', '2022-T1-00', '1570-circa', '-200-circa'],
        };
    }

    /** Mise en forme d'une date BDFI déjà validée */
    public function format(string $date): string
    {
        return match ($this) {
            self::ABREGE   => StrDateformatClair($date, 1),
            self::CLAIR    => StrDateformatClair($date, 0),
            self::FR       => StrDateformatFR($date, 0),
            self::UNIFORME => StrDateformatFR($date, 1),
            self::INTERNE  => $date,
        };
    }
}
