<?php

namespace App\Bdfi\Reports;

use App\Models\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * Collections dont les années de création (year_start) ou de fin (year_end) sont incohérentes :
 *  - création postérieure à la première publication rattachée ;
 *  - fin antérieure à la dernière publication rattachée ;
 *  - création postérieure à la fin.
 * Seules les publications parues sont prises en compte, par l'année de leur date de parution. Les années absentes
 * (création à 0, fin vide) et les dates de parution à l'année incertaine ("199?") ne sont pas comparées.
 * Utilisé par le rapport /admin/rapports/collections-annees.
 */
final class CollectionYearErrors
{
    /**
     * @return SupportCollection<int, object{collection: Collection, early: SupportCollection, late: SupportCollection, reversed: bool}>
     *         early : publications parues avant la création, late : parues après la fin (triées par date) ;
     *         lignes triées par nom de collection
     */
    public static function list(): SupportCollection
    {
        // Une ligne par collection et par année de parution : le tri des années valides se fait en PHP
        $years = DB::table('collection_publication as cp')
            ->join('publications as p', 'p.id', '=', 'cp.publication_id')
            ->whereNull('cp.deleted_at')->whereNull('p.deleted_at')
            ->where('p.status', 'paru')
            ->selectRaw('DISTINCT cp.collection_id, SUBSTR(p.approximate_parution, 1, 4) AS year')
            ->get()
            ->filter(fn ($r) => self::year($r->year) !== null)
            ->groupBy('collection_id')
            ->map(fn ($rows) => $rows->map(fn ($r) => (int) $r->year));

        $collections = Collection::with('publisher:id,name')
            ->where(fn ($q) => $q->where('year_start', '>', 0)->orWhere('year_end', '>', 0))
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'slug', 'publisher_id', 'year_start', 'year_end'])
            ->filter(function (Collection $c) use ($years) {
                $published = $years->get($c->id);

                return self::isReversed($c)
                    || ($published && $c->year_start && $published->min() < $c->year_start)
                    || ($published && $c->year_end && $published->max() > $c->year_end);
            });

        $publications = DB::table('collection_publication as cp')
            ->join('publications as p', 'p.id', '=', 'cp.publication_id')
            ->whereNull('cp.deleted_at')->whereNull('p.deleted_at')
            ->where('p.status', 'paru')
            ->whereIn('cp.collection_id', $collections->pluck('id'))
            ->orderBy('p.approximate_parution')->orderBy('p.id')
            ->get(['cp.collection_id', 'p.id', 'p.name', 'p.slug', 'p.approximate_parution'])
            ->groupBy('collection_id');

        return $collections->map(function (Collection $c) use ($publications) {
            $dated = $publications->get($c->id, collect())
                ->filter(fn ($p) => self::year($p->approximate_parution) !== null);

            return (object) [
                'collection' => $c,
                'early'      => $c->year_start
                    ? $dated->filter(fn ($p) => self::year($p->approximate_parution) < $c->year_start)->values() : collect(),
                'late'       => $c->year_end
                    ? $dated->filter(fn ($p) => self::year($p->approximate_parution) > $c->year_end)->values() : collect(),
                'reversed'   => self::isReversed($c),
            ];
        })->values();
    }

    public static function count(): int
    {
        return self::list()->count();
    }

    private static function isReversed(Collection $collection): bool
    {
        return $collection->year_start && $collection->year_end && $collection->year_start > $collection->year_end;
    }

    /** Année d'une date BDFI, null si elle n'est pas connue avec certitude */
    private static function year(?string $date): ?int
    {
        return preg_match('/^\d{4}/', (string) $date, $m) && (int) $m[0] > 0 ? (int) $m[0] : null;
    }
}
