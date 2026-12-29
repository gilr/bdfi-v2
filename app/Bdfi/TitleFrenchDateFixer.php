<?php

namespace App\Bdfi;

use App\Bdfi\Reports\CriticalReports;
use App\Bdfi\Reports\PublicationTextDateErrors;
use App\Models\Title;
use Illuminate\Support\Facades\DB;

/**
 * Correction de la date de première parution française (copyright_fr) des textes postérieurs à une publication
 * qui les contient (rapport /admin/rapports/publications-dates-textes).
 *
 *  - Textes traduits : cette date n'existait pas dans les fichiers d'origine, elle a été reprise de la première
 *    publication insérée en base. Correction EN BLOC, avec la date de la plus ancienne publication connue.
 *  - Textes non traduits : l'erreur peut être ailleurs (publication mal datée, mauvais texte). Correction un par un,
 *    décidée par l'utilisateur, de la date française et du copyright, qui coïncident.
 *
 * Les enregistrements passent par le modèle : chaque changement figure dans l'historique.
 */
final class TitleFrenchDateFixer
{
    /** Date complète, seule forme recopiée dans un texte */
    private const DATE = '/^\d{4}-(\d{2}-\d{2}|T[1-4]-00)$/';

    /**
     * Corrections en bloc possibles pour les textes traduits.
     *
     * @param array<int, object>|null $rows lignes du rapport (PublicationTextDateErrors::list()), relues si absentes
     * @return array{dates: array<int, string>, skipped: array<int, string>} id du texte => nouvelle date ;
     *         id du texte => raison pour laquelle il n'est pas corrigé en bloc
     */
    public static function plan(?array $rows = null): array
    {
        $dates = [];
        $skipped = [];

        $byTitle = collect($rows ?? PublicationTextDateErrors::list())
            ->filter(fn ($r) => $r->kind === PublicationTextDateErrors::TRANSLATED)
            ->groupBy('title_id');

        foreach ($byTitle as $titleId => $group) {
            // La plus ancienne : celle dont la période se termine en premier. Aucune autre publication ne peut
            // alors être antérieure avec certitude, et "1980-05" est préféré à "1980" seul.
            $oldest = $group
                ->filter(fn ($r) => $r->status === 'paru' && preg_match(self::DATE, $r->pub_date))
                ->sortBy(fn ($r) => VariantDates::range($r->pub_date)[1])
                ->first();

            if (!$oldest) {
                $skipped[$titleId] = 'aucune publication parue à la date complète';
            } elseif (VariantDates::isEarlier($oldest->pub_date, $oldest->copyright)) {
                $skipped[$titleId] = "publication antérieure au copyright VO ({$oldest->copyright})";
            } else {
                $dates[$titleId] = $oldest->pub_date;
            }
        }

        // Une variante ne doit pas devenir antérieure à son parent (dont la date est peut-être corrigée elle aussi) ;
        // un épisode de feuilleton l'est normalement. Écarter un texte peut en écarter d'autres : jusqu'à stabilité.
        $variants = DB::table('titles as c')->join('titles as p', 'p.id', '=', 'c.parent_id')
            ->whereNull('p.deleted_at')->whereColumn('p.id', '<>', 'c.id')
            ->where('c.variant_type', '<>', 'feuilleton')
            ->whereNotNull('c.parent_id')
            ->get(['c.id', 'p.id as parent_id', 'p.name as parent', 'p.copyright_fr as parent_date'])
            ->filter(fn ($v) => isset($dates[$v->id]));
        do {
            $changed = false;
            foreach ($variants as $v) {
                $parentDate = $dates[$v->parent_id] ?? $v->parent_date;
                if (isset($dates[$v->id]) && VariantDates::isEarlier($dates[$v->id], $parentDate)) {
                    unset($dates[$v->id]);
                    $skipped[$v->id] = "variante qui deviendrait antérieure à son parent, « {$v->parent} » #{$v->parent_id} ({$parentDate})";
                    $changed = true;
                }
            }
        } while ($changed);

        return ['dates' => $dates, 'skipped' => $skipped];
    }

    /** Corrige en bloc les textes traduits (calcul refait au moment de la correction) ; renvoie le nombre de textes corrigés */
    public static function fixTranslated(): int
    {
        $dates = self::plan()['dates'];

        DB::transaction(function () use ($dates) {
            foreach (array_chunk($dates, 200, true) as $chunk) {
                foreach (Title::whereIn('id', array_keys($chunk))->get() as $title) {
                    $title->copyright_fr = $chunk[$title->id];
                    $title->save();
                }
            }
        });
        CriticalReports::forget();

        return count($dates);
    }

    /**
     * Donne à un texte NON TRADUIT la date d'une publication qui le contient : date française, et copyright s'il est
     * postérieur. Renvoie null si le couple n'est pas (ou plus) une erreur corrigeable du rapport.
     */
    public static function fixUntranslated(int $titleId, int $publicationId): ?Title
    {
        $row = collect(PublicationTextDateErrors::list())->first(fn ($r) => $r->title_id === $titleId
            && $r->publication_id === $publicationId && self::isForcible($r));
        $title = $row ? Title::find($titleId) : null;
        if (!$title) {
            return null;
        }

        if (VariantDates::isEarlier($row->pub_date, $title->copyright_fr)) {
            $title->copyright_fr = $row->pub_date;
        }
        if (VariantDates::isEarlier($row->pub_date, $title->copyright)) {
            // Le copyright est normalement connu à l'année près (AAAA-00-00) : on garde la précision en place
            $title->copyright = preg_match('/^\d{4}(-00-00)?$/', (string) $title->copyright)
                ? substr($row->pub_date, 0, 4) : $row->pub_date;
        }
        $title->save();
        CriticalReports::forget();

        return $title;
    }

    /** La ligne du rapport peut-elle être corrigée par le bouton « dater le texte » ? */
    public static function isForcible(object $row): bool
    {
        return $row->kind === PublicationTextDateErrors::UNTRANSLATED
            && $row->status === 'paru' && preg_match(self::DATE, $row->pub_date) === 1;
    }
}
