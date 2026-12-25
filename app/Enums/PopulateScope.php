<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Suivi des données V2 : ouvrages couverts par une ligne d'éditeur */
enum PopulateScope: string implements HasLabel
{
    case OUTSIDE = 'hors_collection';   // ses ouvrages qui ne sont dans aucune collection
    case ALL     = 'toutes';            // tous ses ouvrages, avec ou sans collection

    public function getLabel(): ?string
    {
        return match ($this) {
            self::OUTSIDE => 'hors collection',
            self::ALL     => 'toutes collections',
        };
    }
}
