<?php

namespace App\Bdfi\Reports;

use App\Bdfi\VariantDates;
use Illuminate\Support\Facades\DB;

/**
 * Publications datées AVANT un texte qu'elles contiennent (ou, inversement, textes postérieurs à la publication
 * qui les contient) : la date de la publication précède la première parution française (copyright_fr) ou le
 * copyright (première publication originale) du texte. Une ligne par couple publication / texte.
 * Seule une antériorité CERTAINE est signalée (VariantDates) ; les dates inconnues ou "circa" ne sont pas comparées,
 * ni les ouvrages "jamais parus". Une réédition postérieure au texte est évidemment normale.
 * Chaque ligne a un genre (kind), selon la correction possible (voir App\Bdfi\TitleFrenchDateFixer).
 * Utilisé par le rapport /admin/rapports/publications-dates-textes et par le compteur d'erreurs critiques.
 */
final class PublicationTextDateErrors
{
    /** Texte traduit dont la date française est postérieure à la publication : corrigeable en bloc */
    public const TRANSLATED = 'translated';
    /** Texte traduit dont seul le copyright VO est postérieur à la publication : à examiner */
    public const TRANSLATED_COPYRIGHT = 'translated_copyright';
    /** Texte non traduit (ni traducteur, ni titre VO) : au cas par cas */
    public const UNTRANSLATED = 'untranslated';

    /** Les deux dates de texte comparées à celle de la publication : colonne => libellé de l'erreur */
    private const TEXT_DATES = [
        'copyright_fr' => 'antérieure à la 1ère parution fr du texte',
        'copyright'    => 'antérieure au copyright du texte',
    ];

    /**
     * @return array<int, object> couples (publication_id, publication, publication_slug, publisher, pub_date, status, title_id, title,
     *         title_slug, copyright, copyright_fr, kind, problems[]), triés par date de publication puis titre
     */
    public static function list(): array
    {
        // Présélection par l'année en SQL (SUBSTR : compatible MySQL et SQLite), comparaison précise en PHP
        $query = DB::table('table_of_content as toc')
            ->join('publications as p', 'p.id', '=', 'toc.publication_id')
            ->join('titles as t', 't.id', '=', 'toc.title_id')
            ->leftJoin('publishers as pu', 'pu.id', '=', 'p.publisher_id')
            ->whereNull('toc.deleted_at')->whereNull('p.deleted_at')->whereNull('t.deleted_at')
            ->where('p.status', '<>', 'abandon')
            ->whereRaw("SUBSTR(p.approximate_parution, 1, 1) BETWEEN '0' AND '9'")
            ->where('p.approximate_parution', 'not like', '%circa%')
            ->where(function ($q) {
                foreach (array_keys(self::TEXT_DATES) as $column) {
                    $q->orWhere(fn ($q) => $q
                        ->whereRaw("SUBSTR(t.{$column}, 1, 1) BETWEEN '0' AND '9'")
                        ->where("t.{$column}", 'not like', '%circa%')
                        ->whereRaw("SUBSTR(p.approximate_parution, 1, 4) <= SUBSTR(t.{$column}, 1, 4)"));
                }
            })
            ->select('p.id as publication_id', 'p.name as publication', 'p.slug as publication_slug', 'pu.name as publisher',
                'p.approximate_parution as pub_date',
                'p.status', 't.id as title_id', 't.name as title', 't.slug as title_slug', 't.copyright', 't.copyright_fr',
                't.translators', 't.title_vo')
            ->orderBy('p.approximate_parution')->orderBy('p.name')->orderBy('t.name');

        $errors = [];
        foreach ($query->get() as $row) {
            $row->problems = [];
            foreach (self::TEXT_DATES as $column => $label) {
                if (VariantDates::isEarlier($row->pub_date, $row->{$column})) {
                    $row->problems[] = "Date de la publication ({$row->pub_date}) {$label} ({$row->{$column}})";
                }
            }
            if ($row->problems) {
                $row->kind = self::kind($row);
                $errors[] = $row;
            }
        }

        return $errors;
    }

    private static function kind(object $row): string
    {
        // Un titre VO sans traducteur indiqué est aussi une traduction
        if (trim((string) $row->translators) === '' && trim((string) $row->title_vo) === '') {
            return self::UNTRANSLATED;
        }

        return VariantDates::isEarlier($row->pub_date, $row->copyright_fr) ? self::TRANSLATED : self::TRANSLATED_COPYRIGHT;
    }

    public static function count(): int
    {
        return count(self::list());
    }
}
