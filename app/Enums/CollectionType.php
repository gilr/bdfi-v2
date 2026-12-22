<?php

namespace App\Enums;
use Filament\Support\Contracts\HasLabel;

enum CollectionType: string implements HasLabel {
    case COLLECTION = 'collection';
    case ENSEMBLE   = 'ensemble';
    case REVUE      = 'revue';
    case FANZINE    = 'fanzine';
    case MAGAZINE   = 'magazine';
    case JOURNAL    = 'journal';
    case ALMANACH   = 'almanach';
    case PLAQUETTE  = 'plaquette';
    case ANTHO_P    = 'antho-p';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::COLLECTION => 'Collection',
            self::ENSEMBLE   => 'Ensemble de publications',
            self::REVUE      => 'Revue',
            self::FANZINE    => 'Fanzine',
            self::MAGAZINE   => 'Magazine',
            self::JOURNAL    => 'Journal',
            self::ALMANACH   => 'Almanach',
            self::PLAQUETTE  => 'Plaquette',
            self::ANTHO_P    => 'Anthologie périodique',
        };
    }
}
