<?php

namespace App\Support;

use App\Models\Publication;
use App\Models\Reprint;
use App\Models\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Publications masquées (is_visible à faux) : absentes de toutes les pages publiques, administrateurs compris,
 * avec leurs retirages et les textes qui ne figurent dans aucune autre publication.
 *
 * Le middleware HideInvisiblePublications l'active pour la requête en cours, sur les routes publiques ; les modèles
 * Publication, Title et Reprint appliquent alors le filtre à toutes leurs requêtes (listes, recherches, relations).
 * Zone admin, Filament, imports et commandes : jamais actif, tout y reste visible et modifiable.
 */
class PublicVisibility
{
    private const ACTIVE = 'bdfi.hide_invisible';
    private const PUBLICATIONS = 'bdfi.hidden_publications';
    private const TITLES = 'bdfi.hidden_titles';

    public static function enable(): void
    {
        request()->attributes->set(self::ACTIVE, true);
    }

    public static function active(): bool
    {
        return (bool) request()->attributes->get(self::ACTIVE, false);
    }

    /** Filtre global à poser sur un modèle : $column ne doit pas être dans la liste donnée par $hiddenIds */
    public static function scope(string $column, callable $hiddenIds): \Closure
    {
        return function (Builder $query) use ($column, $hiddenIds) {
            if (self::active() && ($ids = $hiddenIds()) !== []) {
                $query->where(fn (Builder $q) => $q->whereNotIn($q->qualifyColumn($column), $ids)
                    ->orWhereNull($q->qualifyColumn($column)));
            }
        };
    }

    /** @return int[] publications masquées (lues une fois par requête) */
    public static function hiddenPublicationIds(): array
    {
        return self::once(self::PUBLICATIONS, fn () => DB::table('publications')->where('is_visible', false)
            ->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    /**
     * @return int[] textes présents dans une publication masquée et dans aucune visible. Un texte dont une variante
     * ou un épisode reste visible est gardé : la page de cette variante y renvoie.
     */
    public static function hiddenTitleIds(): array
    {
        return self::once(self::TITLES, function () {
            $publications = self::hiddenPublicationIds();
            if ($publications === []) {
                return [];
            }
            $candidates = DB::table('table_of_content')->whereNull('deleted_at')
                ->whereIn('publication_id', $publications)->distinct()->pluck('title_id');
            $shown = DB::table('table_of_content as toc')->join('publications as p', 'p.id', '=', 'toc.publication_id')
                ->whereNull('toc.deleted_at')->whereNull('p.deleted_at')->where('p.is_visible', true)
                ->whereIn('toc.title_id', $candidates)->distinct()->pluck('toc.title_id');
            $hidden = $candidates->diff($shown);
            $withVisibleVariant = DB::table('titles')->whereNull('deleted_at')
                ->whereIn('parent_id', $hidden)->whereNotIn('id', $hidden)->pluck('parent_id');

            return $hidden->diff($withVisibleVariant)->map(fn ($id) => (int) $id)->values()->all();
        });
    }

    /** Historique public : types de fiches et identifiants à ne pas montrer */
    public static function hiddenRecords(): array
    {
        return array_filter([
            Publication::class => self::hiddenPublicationIds(),
            Title::class => self::hiddenTitleIds(),
            Reprint::class => DB::table('reprints')->whereIn('publication_id', self::hiddenPublicationIds())->pluck('id')->all(),
        ]);
    }

    private static function once(string $key, callable $value): array
    {
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $attributes->set($key, $value());
        }

        return $attributes->get($key);
    }
}
