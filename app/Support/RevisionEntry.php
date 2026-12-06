<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Une révision mise en forme par RevisionPresenter, prête à afficher.
 */
class RevisionEntry
{
    public function __construct(
        public readonly int $id,
        public readonly ?Carbon $date,
        public readonly ?int $userId,
        public readonly string $action,       // creation, suppression, restauration, modification, ajout_valeur, effacement
        public readonly string $modelClass,   // App\Models\Publication...
        public readonly int $modelId,
        public readonly string $type,         // publication, auteur...
        public readonly string $nom,          // nom de la fiche
        public readonly ?string $url,         // lien vers la fiche, null si aucun ou fiche disparue
        public readonly ?string $champ,       // libellé du champ (null pour création / suppression / restauration)
        public readonly ?string $ancien,
        public readonly ?string $nouveau,
        public readonly string $texte,        // phrase en texte brut
        public readonly HtmlString $html,     // phrase en HTML (nom en gras, avec lien si possible)
    ) {
    }
}
