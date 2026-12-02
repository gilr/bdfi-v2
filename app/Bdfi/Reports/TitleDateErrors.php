<?php

namespace App\Bdfi\Reports;

use App\Bdfi\VariantDates;
use Illuminate\Support\Facades\DB;

/**
 * Textes dont la date de première publication en français (copyright_fr) est antérieure à celle de leur première
 * publication originale (copyright) : impossible, une traduction ne précède pas l'original.
 * Seule une antériorité CERTAINE est signalée (VariantDates : la période de copyright_fr se termine avant que
 * celle de copyright commence) ; les dates inconnues, "circa" ou avant notre ère ne sont pas comparées.
 * Utilisé par le rapport /admin/rapports/textes-dates et par le compteur d'erreurs critiques.
 */
final class TitleDateErrors
{
    /**
     * @return array<int, object> textes (id, name, slug, copyright, copyright_fr), triés par date fr puis titre
     */
    public static function list(): array
    {
        // Présélection par l'année en SQL (SUBSTR : compatible MySQL et SQLite), comparaison précise en PHP
        $candidates = DB::table('titles')
            ->whereNull('deleted_at')
            ->whereRaw("SUBSTR(copyright_fr, 1, 1) BETWEEN '0' AND '9'")
            ->whereRaw("SUBSTR(copyright, 1, 1) BETWEEN '0' AND '9'")
            ->where('copyright_fr', 'not like', '%circa%')
            ->where('copyright', 'not like', '%circa%')
            ->whereRaw('SUBSTR(copyright_fr, 1, 4) <= SUBSTR(copyright, 1, 4)')
            ->select('id', 'name', 'slug', 'copyright', 'copyright_fr')
            ->orderBy('copyright_fr')->orderBy('name')
            ->get();

        return $candidates->filter(fn ($t) => VariantDates::isEarlier($t->copyright_fr, $t->copyright))->values()->all();
    }

    public static function count(): int
    {
        return count(self::list());
    }
}
