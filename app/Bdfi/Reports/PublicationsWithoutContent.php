<?php

namespace App\Bdfi\Reports;

use App\Enums\PublicationStatus;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Builder;

/**
 * Publications sans aucun contenu : aucune ligne dans le sommaire (table_of_content). Le contenu principal est
 * indispensable (il est créé avec la publication) ; il manque par exemple après une duplication Filament, qui
 * ne recopie pas les liens vers les textes. Les ouvrages "jamais parus" ne sont pas concernés.
 */
final class PublicationsWithoutContent
{
    public static function query(): Builder
    {
        return Publication::where('status', '<>', PublicationStatus::ABANDONNE->value)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('table_of_content')
                ->whereColumn('table_of_content.publication_id', 'publications.id')
                ->whereNull('table_of_content.deleted_at'));
    }

    public static function count(): int
    {
        return self::query()->count();
    }
}
