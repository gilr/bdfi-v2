<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** États du suivi des données V2 (statut global et états de détail de populate_items). Vide en base : pas encore renseigné. */
enum PopulateStatus: string implements HasLabel
{
    case A_FAIRE  = 'a_faire';
    case EN_COURS = 'en_cours';
    case A_FINIR  = 'a_finir';
    case QUASI_OK = 'quasi_ok';
    case OK       = 'ok';
    case NA       = 'na';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::A_FAIRE  => 'À faire',
            self::EN_COURS => 'En cours',
            self::A_FINIR  => 'À finir',
            self::QUASI_OK => 'Quasi OK',
            self::OK       => 'OK',
            self::NA       => 'n/a',
        };
    }

    /** Couleur de fond du champ dans la page de suivi */
    public function background(): string
    {
        return match ($this) {
            self::A_FAIRE  => '#fbcfe0',   // rose clair
            self::EN_COURS => '#fef3a5',   // jaune clair
            self::A_FINIR  => '#fed3a2',   // orange clair
            self::QUASI_OK => '#d5f5d0',   // vert clair
            self::OK       => '#86d98f',   // vert
            self::NA       => '#e5e7eb',   // gris clair
        };
    }
}
