<?php

namespace App\Bdfi\Import;

/**
 * Nombres de pages d'un ouvrage importé, que l'ouvrage soit vérifié ou non :
 *   DPI (dernier numéro de page imprimé, façon BNF)  => publications.pages_dpi
 *   DPU (dernier numéro de page utile)               => publications.pages_dpu
 *   PTO (pagination totale)                          => publications.pagination
 *
 * Tolérance pour un nombre de pages sans précision ("240 pages") :
 *   - pas de DPI (seul, avec PTO ou avec DPU) : c'est le DPI ;
 *   - DPI déjà donné : c'est la pagination totale ;
 *   - valeur qui n'est pas un nombre entier ("xiv + 256") : pagination totale, seul champ à accepter du texte.
 * Si la place est déjà prise (DPI et PTO donnés), il est ignoré : les valeurs précises priment.
 */
final class BookPages
{
    /** @return array{pages_dpi: string, pages_dpu: string, pagination: string} */
    public static function resolve(mixed $dpi, mixed $dpu, mixed $pto, mixed $pages): array
    {
        [$dpi, $dpu, $pto, $pages] = array_map(self::clean(...), [$dpi, $dpu, $pto, $pages]);

        if ($pages !== '') {
            if ($dpi === '' && ctype_digit($pages)) {
                $dpi = $pages;
            } elseif ($pto === '') {
                $pto = $pages;
            }
        }

        return ['pages_dpi' => $dpi, 'pages_dpu' => $dpu, 'pagination' => $pto];
    }

    /** Sans aucun chiffre ("?", "??") : valeur inconnue */
    private static function clean(mixed $value): string
    {
        $value = trim((string) $value);

        return preg_match('/\d/', $value) ? $value : '';
    }
}
