<?php

namespace App\Bdfi\Reports;

use App\Enums\PublicationStatus;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Builder;

/**
 * Publications sans aucun contenu : aucune ligne dans le sommaire (table_of_content). Le contenu principal est
 * indispensable (il est créé avec la publication) ; il manque par exemple après une duplication Filament, qui
 * ne recopie pas les liens vers les textes. Les ouvrages "jamais parus" ne sont pas concernés.
 * Les ouvrages "annoncés" sont à part (non critiques, non comptés) : leur contenu peut être un inédit, qu'on
 * ne rattache pas encore pour ne pas le faire apparaître dans les bibliographies des auteurs.
 */
final class PublicationsWithoutContent
{
    /** Cas critiques : publications parues (ou d'état autre qu'annoncé / abandonné) sans contenu */
    public static function query(): Builder
    {
        return self::withoutContent()
            ->whereNotIn('status', [PublicationStatus::ABANDONNE->value, PublicationStatus::ANNONCE->value]);
    }

    /** Annoncées sans contenu : normal si le contenu est un inédit, à examiner sinon */
    public static function announcedQuery(): Builder
    {
        return self::withoutContent()->where('status', PublicationStatus::ANNONCE->value);
    }

    public static function count(): int
    {
        return self::query()->count();
    }

    private static function withoutContent(): Builder
    {
        return Publication::whereNotExists(fn ($q) => $q->selectRaw('1')->from('table_of_content')
            ->whereColumn('table_of_content.publication_id', 'publications.id')
            ->whereNull('table_of_content.deleted_at'));
    }
}
