<?php

namespace App\Support;

use App\Models\Publication;
use App\Models\Reprint;
use App\Models\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Publications masquées (is_visible à faux) : absentes de toutes les pages publiques, administrateurs compris,
 * avec leurs retirages et les textes qui ne figurent dans aucune autre publication.
 * Textes masqués (is_visible à faux) : absents aussi, avec leurs variantes et épisodes.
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

    /** @return int[] textes à ne pas montrer : masqués eux-mêmes, ou présents seulement dans des publications masquées */
    public static function hiddenTitleIds(): array
    {
        return self::once(self::TITLES, function () {
            // Texte masqué : ses variantes et épisodes aussi (même œuvre, et leurs pages renvoient à lui)
            $hidden = DB::table('titles')->where('is_visible', false)->pluck('id');
            if ($hidden->isNotEmpty()) {
                $hidden = $hidden->concat(DB::table('titles')->whereIn('parent_id', $hidden)->pluck('id'));
            }

            return $hidden->concat(self::titlesOnlyInHiddenPublications($hidden->all()))
                ->map(fn ($id) => (int) $id)->unique()->values()->all();
        });
    }

    /**
     * Textes présents dans une publication masquée et dans aucune visible. Un texte dont une variante ou un épisode
     * reste visible est gardé : la page de cette variante y renvoie.
     *
     * @param int[] $hidden textes déjà masqués par ailleurs
     */
    private static function titlesOnlyInHiddenPublications(array $hidden): Collection
    {
        $publications = self::hiddenPublicationIds();
        if ($publications === []) {
            return collect();
        }
        $candidates = DB::table('table_of_content')->whereNull('deleted_at')
            ->whereIn('publication_id', $publications)->distinct()->pluck('title_id');
        $shown = DB::table('table_of_content as toc')->join('publications as p', 'p.id', '=', 'toc.publication_id')
            ->whereNull('toc.deleted_at')->whereNull('p.deleted_at')->where('p.is_visible', true)
            ->whereIn('toc.title_id', $candidates)->distinct()->pluck('toc.title_id');
        $only = $candidates->diff($shown);
        $withVisibleVariant = DB::table('titles')->whereNull('deleted_at')
            ->whereIn('parent_id', $only)->whereNotIn('id', $only->concat($hidden))->pluck('parent_id');

        return $only->diff($withVisibleVariant);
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
