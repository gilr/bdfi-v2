<?php

namespace App\Bdfi\Reports;

use App\Bdfi\Translators\NameLookalikes;
use App\Bdfi\Translators\TranslatorLabel;
use App\Bdfi\Translators\TranslatorMatcher;
use Illuminate\Support\Facades\DB;

/**
 * Écritures d'illustrateurs à corriger, dans les champs texte publications.cover et publications.illustrators,
 * avant un futur rattachement à des fiches. Consultation seule : rien n'est modifié.
 *
 * Convention : « Prénom Nom », « & » entre deux personnes, « (c)Agence », « ? » pour un inconnu, « n/a » sans objet.
 * Un texte abîmé n'est signalé que comme tel : ses noms ne sont analysés qu'une fois réparés.
 *
 * Chaque ligne : text (ou texts), proposal (null si rien de sûr), note, ids (publications concernées).
 */
final class IllustratorSpellings
{
    private const FIELDS = ['cover', 'illustrators'];

    /** Un ancien import a coupé le champ couverture à cette longueur ; la suite est dans l'autre champ */
    private const CUT_LENGTH = 28;

    private const SEPARATORS = '/\s*[&,;+\/]\s*|\s+et\s+/u';

    /** Mots qui remplacent un nom ; « ? » et « n/a » sont les écritures retenues */
    private const NO_NAME = '/^\W*(?:anonymes?|inconnue?s?|divers|collectif|aucune?|néant|n\.?c\.?$)(?!\p{L})/iu';

    /** Prénom Nom peut commencer par une minuscule : « d'Arcos », « von Windisch » */
    private const PARTICLES = "/^(?:de|du|des|da|di|van|von|der|le|la)\s|^[dl]['’]/u";

    /** @return array<string, array<int, array<string, mixed>>> */
    public static function report(): array
    {
        $damaged = [];
        $texts = [];
        $publications = DB::table('publications')->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('cover', '<>', '')->orWhere('illustrators', '<>', ''))
            ->orderBy('id')->get(['id', ...self::FIELDS]);

        foreach ($publications as $publication) {
            $cover = (string) $publication->cover;
            $inside = (string) $publication->illustrators;
            if ($joined = self::joinCut($cover, $inside)) {
                self::add($damaged, trim("$cover | $inside", ' |'), $publication->id, $joined, 'texte coupé entre les deux champs');
                continue;
            }
            foreach ([$cover, $inside] as $text) {
                if (trim($text) === '' || in_array(trim($text), ['?', 'n/a'], true)) {
                    continue;
                }
                if ($damage = self::damage($text)) {
                    self::add($damaged, $text, $publication->id, ...$damage);
                } else {
                    $texts[$text][$publication->id] = $publication->id;
                }
            }
        }

        $report = ['damaged' => $damaged, 'inverted' => [], 'separators' => [], 'ambiguous' => [], 'unknown' => []];
        $names = [];
        foreach ($texts as $text => $ids) {
            $text = (string) $text;
            $parts = array_values(array_filter(preg_split(self::SEPARATORS, trim($text)), fn ($part) => $part !== ''));
            self::checkSeparators($report, $text, $ids);
            self::checkUnknown($report, $text, $parts, $ids);
            foreach ($parts as $part) {
                if (preg_match('/\?/', $part) || preg_match(self::NO_NAME, $part)) {
                    continue;
                }
                if ($proposal = self::invert($part)) {
                    self::addAll($report['inverted'], $part, $ids, $proposal, null);
                } else {
                    $names[$part] = ($names[$part] ?? []) + $ids;
                }
            }
        }

        // Nom inversé déjà écrit « Prénom Nom » ailleurs : cette écriture est meilleure que la nôtre (accents, casse)
        $groups = self::groups($names);
        foreach ($report['inverted'] as &$row) {
            $row['proposal'] = $groups[self::key($row['proposal'])][0]['text'] ?? $row['proposal'];
        }
        unset($row);

        $report['variants'] = self::variants($groups);
        $report['lookalikes'] = self::lookalikes($groups);

        return array_map(fn ($rows) => self::sorted($rows), $report);
    }

    /** Proposition si le texte de couverture a été coupé, sa fin étant dans l'autre champ ; sinon null */
    private static function joinCut(string $cover, string $inside): ?string
    {
        $shifted = preg_match('/\s{2,}\S$/u', $cover) === 1;
        $continued = preg_match('/^\p{Ll}/u', $inside) === 1 && $inside !== 'n/a' && ! preg_match(self::PARTICLES, $inside);
        if (mb_strlen($cover) !== self::CUT_LENGTH || (! $shifted && ! $continued)) {
            return null;
        }
        $parts = preg_split('/\s{2,}/u', trim($cover . ($continued ? $inside : '')), 2);
        // « N » seul : reste d'une ancienne colonne, sans nom d'illustrateur
        $second = trim($parts[1] ?? '');

        return "couverture : {$parts[0]}" . (mb_strlen($second) > 1 ? " ; intérieur : $second" : '');
    }

    /** @return array{0: ?string, 1: string}|null proposition et raison */
    private static function damage(string $text): ?array
    {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded !== $text) {
            return [$decoded, 'code HTML'];
        }
        if (str_contains($text, '_')) {
            return [TranslatorLabel::clean(str_replace('_', ' ', $text)), 'caractère « _ »'];
        }
        if (preg_match('/,(?=(?:com|net|org|fr|de)\b(?!\s+\p{L}))/', $text)) {
            return [preg_replace('/,(?=(?:com|net|org|fr|de)\b)/', '.', $text), 'virgule au lieu d\'un point'];
        }
        if (substr_count($text, '(') !== substr_count($text, ')')) {
            return [null, 'parenthèse seule : texte coupé ?'];
        }
        if (TranslatorLabel::clean($text) !== $text) {
            return [TranslatorLabel::clean($text), 'espaces en trop'];
        }

        return null;
    }

    private static function checkSeparators(array &$report, string $text, array $ids): void
    {
        if (preg_match('/[+\/]/', $text)) {
            self::addAll($report['ambiguous'], $text, $ids, null, null);
        } elseif (preg_match('/[,;]|\s+et\s+/u', $text)) {
            self::addAll($report['separators'], $text, $ids, preg_replace('/\s*[,;&]\s*|\s+et\s+/u', ' & ', $text), null);
        }
    }

    private static function checkUnknown(array &$report, string $text, array $parts, array $ids): void
    {
        foreach ($parts as $part) {
            if ($part === '?') {
                continue;
            }
            $noName = preg_match(self::NO_NAME, $part) === 1;
            if ($noName || str_contains($part, '?')) {
                $alone = count($parts) === 1 && ($noName || preg_match('/^\?+$/', $part));
                self::addAll($report['unknown'], $text, $ids, $alone ? '?' : null, $noName ? null : '« ? » accolé à un nom');

                return;
            }
        }
    }

    /** « COHEN Phil » → « Phil Cohen » ; null si le nom n'est pas inversé. Une agence « (c) » n'est pas un nom. */
    private static function invert(string $part): ?string
    {
        if (preg_match('/^\(c\)/i', $part) || ! ($surname = TranslatorLabel::surname($part))) {
            return null;
        }
        $firstName = trim(mb_substr($part, mb_strlen($surname)));

        $surname = mb_convert_case($surname, MB_CASE_TITLE, 'UTF-8');

        return $firstName . ' ' . preg_replace_callback('/\bMc\p{Ll}/u', fn ($m) => 'Mc' . mb_strtoupper(mb_substr($m[0], 2)), $surname);
    }

    /** Clé commune aux écritures d'un même nom : accents, casse, points, ordre des mots, « (c) » et « .com » ignorés */
    private static function key(string $name): string
    {
        $words = explode(' ', TranslatorMatcher::looseKey(self::bare($name)));
        sort($words);

        return implode(' ', $words);
    }

    private static function bare(string $name): string
    {
        return preg_replace(['/^\(c\)\s*/i', '/\.com$/i'], '', $name);
    }

    /** @return array<string, array<int, array{text: string, ids: int[]}>> écritures par clé, la plus fréquente d'abord */
    private static function groups(array $names): array
    {
        $groups = [];
        foreach ($names as $name => $ids) {
            $key = self::key((string) $name);
            if ($key !== '') {
                $groups[$key][] = ['text' => (string) $name, 'ids' => array_values($ids)];
            }
        }
        foreach ($groups as &$spellings) {
            usort($spellings, fn ($a, $b) => count($b['ids']) <=> count($a['ids']));
        }

        return $groups;
    }

    private static function variants(array $groups): array
    {
        return array_values(array_map(
            fn ($spellings) => ['text' => $spellings[0]['text'], 'spellings' => $spellings],
            array_filter($groups, fn ($spellings) => count($spellings) > 1)
        ));
    }

    private static function lookalikes(array $groups): array
    {
        $byInitial = [];
        foreach ($groups as $spellings) {
            $key = TranslatorMatcher::looseKey(self::bare($spellings[0]['text']));
            $byInitial[$key[0] ?? ''][] = [$key, $spellings[0]];
        }

        $pairs = [];
        foreach ($byInitial as $names) {
            foreach ($names as $i => [$key, $name]) {
                foreach (array_slice($names, $i + 1) as [$otherKey, $other]) {
                    if (NameLookalikes::close($key, $otherKey)) {
                        $pairs[] = ['text' => $name['text'], 'spellings' => [$name, $other]];
                    }
                }
            }
        }

        return $pairs;
    }

    private static function addAll(array &$rows, string $text, array $ids, ?string $proposal, ?string $note): void
    {
        foreach ($ids as $id) {
            self::add($rows, $text, $id, $proposal, $note);
        }
    }

    private static function add(array &$rows, string $text, int $id, ?string $proposal, ?string $note): void
    {
        $rows[$text] ??= ['text' => $text, 'proposal' => $proposal, 'note' => $note, 'ids' => []];
        if (! in_array($id, $rows[$text]['ids'], true)) {
            $rows[$text]['ids'][] = $id;
        }
    }

    private static function sorted(array $rows): array
    {
        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => strcmp(TranslatorMatcher::looseKey(self::bare($a['text'])), TranslatorMatcher::looseKey(self::bare($b['text']))));

        return $rows;
    }
}
