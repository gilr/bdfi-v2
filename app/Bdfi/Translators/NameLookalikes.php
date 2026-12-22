<?php

namespace App\Bdfi\Translators;

use Illuminate\Support\Facades\DB;

/**
 * Noms presque identiques parmi les fiches de traducteurs à créer : faute de frappe probable
 * (« GOULET Gilles » / « GOULLET Gilles »), ou nom et prénom inversés. À corriger dans le libellé
 * des œuvres avant de créer les fiches ; ce peut aussi être deux personnes différentes.
 */
final class NameLookalikes
{
    /** En dessous, deux noms courts se ressemblent par hasard */
    private const MIN_LENGTH = 9;

    /**
     * @param array<string, array{name: string, first_name: ?string, nom_bdfi: string, titles: int}> $new fiches à créer
     * @return array<int, array{name: string, titles: int, other: string, other_titles: ?int, author_id: ?int}>
     *         other_titles : nombre d'œuvres si l'autre nom est aussi à créer ; author_id : fiche existante sinon
     */
    public static function find(array $new): array
    {
        $rows = [];
        $byInitial = [];
        foreach ($new as $row) {
            $rows[] = $row + ['key' => TranslatorMatcher::looseKey($row['name'] . ' ' . $row['first_name'])];
        }
        foreach (DB::table('authors')->whereNull('deleted_at')->get(['id', 'name', 'first_name']) as $author) {
            $key = TranslatorMatcher::looseKey($author->name . ' ' . $author->first_name);
            $byInitial[$key[0] ?? ''][] = [$key, $author->id, trim("{$author->name} {$author->first_name}")];
        }

        $pairs = [];
        foreach ($rows as $i => $row) {
            foreach (array_slice($rows, $i + 1) as $other) {
                if (self::close($row['key'], $other['key']) || self::sameWords($row['key'], $other['key'])) {
                    $pairs[] = ['name' => $row['nom_bdfi'], 'titles' => $row['titles'],
                        'other' => $other['nom_bdfi'], 'other_titles' => $other['titles'], 'author_id' => null];
                }
            }
            foreach ($byInitial[$row['key'][0] ?? ''] ?? [] as [$key, $id, $label]) {
                if (self::close($row['key'], $key)) {
                    $pairs[] = ['name' => $row['nom_bdfi'], 'titles' => $row['titles'],
                        'other' => $label, 'other_titles' => null, 'author_id' => $id];
                }
            }
        }
        usort($pairs, fn ($a, $b) => strcmp(TranslatorMatcher::looseKey($a['name']), TranslatorMatcher::looseKey($b['name'])));

        return $pairs;
    }

    /** Une lettre d'écart, deux pour un nom long */
    private static function close(string $a, string $b): bool
    {
        $length = min(strlen($a), strlen($b));
        if ($length < self::MIN_LENGTH || $a[0] !== $b[0] || abs(strlen($a) - strlen($b)) > 2) {
            return false;
        }

        return levenshtein($a, $b) <= ($length > 14 ? 2 : 1);
    }

    /** Les mêmes mots dans un autre ordre (« DURAND Roger » / « ROGER Durand ») */
    private static function sameWords(string $a, string $b): bool
    {
        if (strlen($a) !== strlen($b)) {
            return false;
        }
        $a = explode(' ', $a);
        $b = explode(' ', $b);
        sort($a);
        sort($b);

        return $a === $b;
    }
}
