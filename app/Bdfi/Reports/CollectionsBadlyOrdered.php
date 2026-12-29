<?php

namespace App\Bdfi\Reports;

use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * Collections dont les publications ne sont pas correctement ordonnées (table de liaison
 * collection_publication) : au moins deux publications de la collection partagent le même
 * "order", ou l'une d'elles a un "order" à 0 - signe qu'elle n'a jamais été (ré)ordonnée.
 * Une collection d'une seule publication n'est jamais signalée (l'ordre n'a pas de sens).
 * Les publications supprimées ne comptent pas : leur liaison avec la collection reste en base.
 * À corriger via l'outil « outils/reordonner-collection ».
 */
final class CollectionsBadlyOrdered
{
    /** @return SupportCollection<int, object{collection_id:int, total:int, distinct_orders:int, zero_orders:int}> */
    public static function list(): SupportCollection
    {
        return collect(DB::select('
            SELECT cp.collection_id, COUNT(*) AS total, COUNT(DISTINCT cp.`order`) AS distinct_orders, SUM(cp.`order` = 0) AS zero_orders
            FROM collection_publication cp
            JOIN publications p ON p.id = cp.publication_id AND p.deleted_at IS NULL
            WHERE cp.deleted_at IS NULL
            GROUP BY cp.collection_id
            HAVING total > 1 AND (distinct_orders < total OR zero_orders > 0)
            ORDER BY cp.collection_id
        '));
    }

    public static function count(): int
    {
        return self::list()->count();
    }
}
