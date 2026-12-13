<?php

namespace App\Bdfi\Reports;

use App\Enums\TitleType;
use Illuminate\Support\Facades\DB;

/**
 * Variantes potentiellement manquantes (rapport non critique) : textes du même auteur, ou d'auteurs reliés
 * par la relation référence / signature, de même type, qui ne sont pas rattachés au même parent, et qui :
 *  - sans titre VO (textes non traduits), portent le même titre ;
 *  - traduits, portent le même titre VO.
 * Les textes concernés sont regroupés : un groupe = des textes qui pourraient n'être qu'une seule œuvre.
 */
final class MissingVariants
{
    /** Types de textes trop génériques pour que deux homonymes soient a priori la même œuvre (« Préface »...) */
    private const IGNORED_TYPES = [
        TitleType::PREFACE, TitleType::POSTFACE, TitleType::SECTION, TitleType::MAGAZINE,
        TitleType::BIBLIO, TitleType::BIO, TitleType::ARTICLE,
    ];

    /**
     * @return array{same_name: int[][], same_vo: int[][]} groupes d'ids de textes, pour chacun des deux cas
     */
    public static function detect(): array
    {
        $ignored = "'" . implode("','", array_map(fn ($t) => $t->value, self::IGNORED_TYPES)) . "'";
        // Le « groupe » d'un texte : son parent s'il en a un, sinon lui-même
        $root = fn (string $t) => "COALESCE(NULLIF($t.parent_id, 0), $t.id)";
        // Un auteur commun, ou deux auteurs reliés par la relation référence / signature (dans un sens ou l'autre)
        $linkedAuthors = "EXISTS (SELECT 1 FROM author_title x
            JOIN author_title y ON y.title_id = b.id AND y.deleted_at IS NULL
            WHERE x.title_id = a.id AND x.deleted_at IS NULL AND (x.author_id = y.author_id
                OR EXISTS (SELECT 1 FROM signatures s WHERE s.deleted_at IS NULL
                    AND ((s.author_id = x.author_id AND s.signature_id = y.author_id)
                      OR (s.author_id = y.author_id AND s.signature_id = x.author_id)))))";
        $common = "a.deleted_at IS NULL AND b.deleted_at IS NULL AND b.id > a.id AND b.type = a.type
            AND a.type NOT IN ($ignored) AND {$root('a')} <> {$root('b')} AND $linkedAuthors";

        $sameName = DB::select("SELECT a.id AS a, b.id AS b FROM titles a JOIN titles b ON b.name = a.name
            WHERE $common AND COALESCE(a.title_vo, '') = '' AND COALESCE(b.title_vo, '') = ''");
        // Titre VO « ? » (ou contenant « ? ») : inconnu, ne permet pas de rapprocher deux textes
        $sameVo = DB::select("SELECT a.id AS a, b.id AS b, a.name AS name_a, b.name AS name_b FROM titles a
            JOIN titles b ON b.title_vo = a.title_vo
            WHERE $common AND a.title_vo <> '' AND a.title_vo NOT LIKE '%?%'");
        // Volumes d'un roman découpé en français (« X - Tome 1 », « X - Tome 2 », « X - L'intégrale ») :
        // même titre VO, mais ce ne sont pas des variantes l'un de l'autre
        $volume = '/\b(tome|vol\.?|volume|partie|int[ée]grale)\b/iu';
        $sameVo = array_filter($sameVo, fn ($p) => $p->name_a === $p->name_b
            || ! (preg_match($volume, $p->name_a) || preg_match($volume, $p->name_b)));

        return ['same_name' => self::group($sameName), 'same_vo' => self::group($sameVo)];
    }

    /**
     * Regroupe les paires (a, b) en ensembles connexes : si A~B et B~C, un seul groupe {A, B, C}.
     *
     * @param  object[]  $pairs
     * @return int[][]
     */
    private static function group(array $pairs): array
    {
        $parent = [];
        $find = function (int $id) use (&$parent, &$find): int {
            $parent[$id] ??= $id;
            return $parent[$id] === $id ? $id : ($parent[$id] = $find($parent[$id]));
        };
        foreach ($pairs as $pair) {
            $parent[$find((int) $pair->a)] = $find((int) $pair->b);
        }

        $groups = [];
        foreach (array_keys($parent) as $id) {
            $groups[$find($id)][] = $id;
        }
        foreach ($groups as &$ids) {
            sort($ids);
        }

        return array_values($groups);
    }
}
