<?php

namespace App\Bdfi\Reports;

use App\Bdfi\Import\BookLookup;
use App\Bdfi\Translators\NameLookalikes;
use App\Bdfi\Translators\TranslatorLabel;
use App\Bdfi\Translators\TranslatorMatcher;
use App\Models\Publication;
use Illuminate\Support\Facades\DB;

/**
 * Écritures d'illustrateurs à corriger, dans les champs texte publications.cover et publications.illustrators,
 * avant un futur rattachement à des fiches. Rien n'est modifié sans l'accord donné ligne par ligne (fix()).
 *
 * Convention : « Prénom Nom » ; « A et B », « A, B et C » pour plusieurs personnes ; « © Studio » pour une agence,
 * une marque ou une société ; « © Illustrateur / Studio » pour les deux ; « ? » pour un inconnu, « n/a » sans objet.
 * Un texte abîmé n'est signalé que comme tel : ses noms ne sont analysés qu'une fois réparés.
 *
 * Chaque ligne : text, ids (publications concernées), choices (corrections possibles, vide si rien de sûr) et
 *  - proposal, note, pour un texte ou un nom à remplacer ; values, si les deux champs sont à réécrire ;
 *  - spellings, pour des écritures à départager.
 */
final class IllustratorSpellings
{
    private const FIELDS = ['cover', 'illustrators'];

    /** Un ancien import a coupé le champ couverture à cette longueur ; la suite est dans l'autre champ */
    private const CUT_LENGTH = 28;

    private const SEPARATORS = '/(\s*[&,;+\/]\s*|\s+et\s+)/u';

    /** Mots qui remplacent un nom ; « ? » et « n/a » sont les écritures retenues */
    private const NO_NAME = '/^\W*(?:anonymes?|inconnue?s?|divers|collectif|aucune?|néant|n\.?c\.?$|n\.i\.$)(?!\p{L})/iu';

    /** Raison sociale : ses « & » et virgules ne séparent pas des personnes */
    private const COMPANY = '/&\s+(?:Co|Cie|Kompanie|Sons|Fils|Brothers|Bros)\b/u';

    /** « N » : marque d'un ancien import, pas d'illustrations intérieures */
    private const NO_INSIDE = ['N', '_N'];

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
            if ($mixed = self::mixedFields($cover, $inside)) {
                [$values, $note] = $mixed;
                $text = trim("$cover | $inside", ' |');
                self::add($damaged, $text, $publication->id, "couverture : {$values['cover']} ; intérieur : {$values['illustrators']}", $note);
                $damaged[$text]['values'] = $values;
                continue;
            }
            if (in_array(trim($inside), self::NO_INSIDE, true)) {
                self::add($damaged, $inside, $publication->id, 'n/a', 'marque « pas d\'illustrations intérieures »');
                $inside = '';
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

        $report = ['damaged' => $damaged, 'inverted' => [], 'separators' => [], 'copyright' => [], 'ambiguous' => [], 'unknown' => []];
        $names = [];
        foreach ($texts as $text => $ids) {
            $text = (string) $text;
            $parts = array_values(array_filter(preg_split(self::SEPARATORS, trim($text)), fn ($part) => $part !== ''));
            self::checkWhole($report, $text, $parts, $ids);
            foreach ($parts as $part) {
                if (preg_match('/\?/', $part) || preg_match(self::NO_NAME, $part)) {
                    continue;
                }
                if ($proposal = self::invert($part)) {
                    self::addAll($report['inverted'], $part, $ids, $proposal, null);
                } else {
                    // « (c)Corbis » et « © Corbis » : même écriture, le signe est traité dans son propre tableau
                    $name = self::copyright($part);
                    $names[$name] = ($names[$name] ?? []) + $ids;
                }
            }
        }

        // Nom inversé déjà écrit « Prénom Nom » ailleurs : cette écriture est meilleure que la nôtre (accents, casse)
        $groups = self::groups($names);
        foreach ($report['inverted'] as &$row) {
            $known = $groups[self::key($row['proposal'])][0]['text'] ?? $row['proposal'];
            $row['proposal'] = preg_replace('/^© /u', '', $known);
        }
        unset($row);

        $report['variants'] = self::variants($groups);
        $report['lookalikes'] = self::lookalikes($groups);

        foreach ($report as $section => $rows) {
            $report[$section] = array_map(fn ($row) => $row + ['choices' => self::choices($section, $row)], self::sorted($rows));
        }

        return $report;
    }

    /**
     * Applique une correction proposée par le rapport, désignée par son jeton. Le rapport est recalculé : un jeton
     * qui n'y figure plus (cas déjà traité, base changée depuis) ne modifie rien.
     *
     * @return array{section: string, value: string, count: int}|null
     */
    public static function fix(string $token): ?array
    {
        foreach (self::report() as $section => $rows) {
            foreach ($rows as $row) {
                foreach ($row['choices'] as $choice) {
                    if (hash_equals($choice['token'], $token)) {
                        $count = DB::transaction(fn () => self::apply($section, $row, $choice));

                        return ['section' => $section, 'value' => $choice['value'], 'count' => $count];
                    }
                }
            }
        }

        return null;
    }

    /** Enregistrement par le modèle : chaque modification figure dans l'historique de la publication */
    private static function apply(string $section, array $row, array $choice): int
    {
        $count = 0;
        foreach (Publication::findMany($choice['ids']) as $publication) {
            foreach (self::FIELDS as $field) {
                $current = (string) $publication->$field;
                $new = match (true) {
                    isset($row['values']) => $row['values'][$field],
                    isset($row['spellings']) => self::replaceNames($current, array_column($row['spellings'], 'text'), $choice['value']),
                    $section === 'inverted' => self::replaceNames($current, [$row['text']], $choice['value']),
                    default => $current === $row['text'] ? $choice['value'] : $current,
                };
                if ($new !== $current) {
                    $publication->$field = $new;
                }
            }
            if ($publication->isDirty(self::FIELDS)) {
                $publication->save();
                $count++;
            }
        }

        return $count;
    }

    /** Remplace des noms dans un texte qui peut en contenir d'autres ; le reste du texte n'est pas touché */
    private static function replaceNames(string $text, array $names, string $value): string
    {
        $parts = preg_split(self::SEPARATORS, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0 && self::copyright($part) !== $value && in_array(self::copyright($part), $names, true)) {
                $parts[$i] = $value;
            }
        }

        return implode('', $parts);
    }

    /** @return array<int, array{value: string, ids: int[], token: string}> corrections possibles d'une ligne */
    private static function choices(string $section, array $row): array
    {
        $choices = [];
        if (isset($row['spellings'])) {
            foreach ($row['spellings'] as $spelling) {
                // Publications à modifier : celles des autres écritures
                $others = array_filter($row['spellings'], fn ($other) => $other['text'] !== $spelling['text']);
                $choices[] = ['value' => $spelling['text'], 'ids' => array_values(array_unique(array_merge(...array_column($others, 'ids'))))];
            }
        } elseif ($row['proposal'] !== null) {
            $choices[] = ['value' => $row['proposal'], 'ids' => $row['ids']];
        }
        $from = implode(' | ', array_column($row['spellings'] ?? [$row], 'text'));

        return array_map(fn ($choice) => $choice + ['token' => sha1("$section\n$from\n{$choice['value']}")], $choices);
    }

    /**
     * Les deux champs mélangés par un ancien import : texte de couverture coupé, sa fin étant dans l'autre champ,
     * ou marque « N » restée dans la couverture.
     *
     * @return array{0: array{cover: string, illustrators: string}, 1: string}|null valeurs des deux champs et raison
     */
    private static function mixedFields(string $cover, string $inside): ?array
    {
        $noInside = in_array(trim($inside), ['', '?', 'n/a', ...self::NO_INSIDE], true);
        $mark = 'marque « pas d\'illustrations intérieures »';
        if ($noInside && preg_match('/^(.*\S)(?:\s+_|\s{2,})N$/u', $cover, $m)) {
            return [['cover' => self::tidy(TranslatorLabel::clean($m[1])), 'illustrators' => 'n/a'], $mark];
        }

        $continued = preg_match('/^\p{Ll}/u', $inside) === 1 && $inside !== 'n/a' && ! preg_match(self::PARTICLES, $inside);
        if (mb_strlen($cover) !== self::CUT_LENGTH || ! $continued) {
            return null;
        }
        $parts = preg_split('/\s{2,}/u', trim($cover . $inside), 2);
        if (! isset($parts[1]) && preg_match('/^(.+) \1$/u', $parts[0], $m)) {
            $parts = [$m[1], $m[1]];   // même texte dans les deux champs, séparés d'une seule espace
        }
        $second = trim($parts[1] ?? '?');

        return [[
            'cover' => self::tidy($parts[0]),
            'illustrators' => in_array($second, self::NO_INSIDE, true) ? 'n/a' : self::tidy($second),
        ], 'texte coupé entre les deux champs'];
    }

    /** @return array{0: ?string, 1: string}|null proposition et raison */
    private static function damage(string $text): ?array
    {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded !== $text) {
            return [self::tidy($decoded), 'code HTML'];
        }
        if (str_contains($text, '_')) {
            return [self::tidy(TranslatorLabel::clean(str_replace('_', ' ', $text))), 'caractère « _ »'];
        }
        if (preg_match('/,(?=(?:com|net|org|fr|de)\b(?!\s+\p{L}))/', $text)) {
            return [self::tidy(preg_replace('/,(?=(?:com|net|org|fr|de)\b)/', '.', $text)), 'virgule au lieu d\'un point'];
        }
        if (substr_count($text, '(') !== substr_count($text, ')')) {
            return [null, 'parenthèse seule : texte coupé ?'];
        }
        if (TranslatorLabel::clean($text) !== $text) {
            return [self::tidy(TranslatorLabel::clean($text)), 'espaces en trop'];
        }

        return null;
    }

    /** Range un texte entier dans le premier tableau qui le concerne ; la proposition corrige tout à la fois */
    private static function checkWhole(array &$report, string $text, array $parts, array $ids): void
    {
        $tidy = self::tidy($text);
        $noName = array_filter($parts, fn ($part) => preg_match(self::NO_NAME, $part) === 1);
        $unsure = array_filter($parts, fn ($part) => $part !== '?' && str_contains($part, '?'));

        if (preg_match('/[+\/]/', $text)) {
            // « © Illustrateur / Studio » est l'écriture retenue
            if ($tidy !== $text || str_contains($text, '+') || ! str_contains($text, '©')) {
                self::addAll($report['ambiguous'], $text, $ids, $tidy !== $text ? $tidy : null, null);
            }
        } elseif ($noName) {
            // « Anonyme XVIème » dit quelque chose de plus : à voir
            $alone = count($parts) === 1 && preg_match('/^\W*[\p{L}.]+$/u', $text);
            self::addAll($report['unknown'], $text, $ids, $alone ? '?' : null, null);
        } elseif ($unsure) {
            $tidy = preg_match('/^\?+$/', $text) ? '?' : $tidy;
            self::addAll($report['unknown'], $text, $ids, $tidy !== $text ? $tidy : null, '« ? » accolé à un nom');
        } elseif (self::separators($text) !== $text) {
            self::addAll($report['separators'], $text, $ids, self::separators($text) === null ? null : $tidy, null);
        } elseif ($tidy !== $text) {
            self::addAll($report['copyright'], $text, $ids, $tidy, null);
        }
    }

    /** Signe copyright et séparateurs selon la convention ; les séparateurs douteux sont laissés */
    private static function tidy(string $text): string
    {
        $text = self::copyright($text);

        return self::separators($text) ?? $text;
    }

    /** « (c)Corbis » → « © Corbis » ; de même « ? Corbis », où le signe a été perdu par un ancien import */
    private static function copyright(string $text): string
    {
        $text = BookLookup::copyrightSign($text);
        $text = preg_replace('/(^|[&,;+\/]\s*|\s(?:et|-)\s+)\?\s+(?=\p{L})(?!(?:et|ou)\s)/u', '$1© ', $text);

        return trim($text);
    }

    /** « A & B » → « A et B », « A ; B & C » → « A, B et C », de part et d'autre de « / » et « + » ; null si douteux */
    private static function separators(string $text): ?string
    {
        if (preg_match('/\((?!c\))/i', $text)) {
            return $text;   // les parenthèses contiennent leur propre énumération
        }
        if (preg_match(self::COMPANY, $text)) {
            return preg_match('/[,;]/', $text) ? null : $text;
        }
        $sides = preg_split('/(\s*[+\/]\s*)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($sides as $i => $side) {
            $names = $i % 2 ? [] : preg_split('/\s*[,;]\s*|\s+&\s+|\s+et\s+/u', $side);
            if (count($names) < 2) {
                continue;
            }
            foreach ($names as $name) {
                if ($name === '' || (preg_match('/^\p{Ll}/u', $name) && ! preg_match(self::PARTICLES, $name))) {
                    return null;   // « Détail miniature, ca 1412 »
                }
            }
            $last = array_pop($names);
            $sides[$i] = implode(', ', $names) . " et $last";
        }

        return implode('', $sides);
    }

    /** « COHEN Phil » → « Phil Cohen » ; null si le nom n'est pas inversé. Une agence « © » n'est pas un nom. */
    private static function invert(string $part): ?string
    {
        if (preg_match('/^(?:\(c\)|©)/iu', $part) || ! ($surname = TranslatorLabel::surname($part))) {
            return null;
        }
        $firstName = trim(mb_substr($part, mb_strlen($surname)));

        $surname = mb_convert_case($surname, MB_CASE_TITLE, 'UTF-8');

        return $firstName . ' ' . preg_replace_callback('/\bMc\p{Ll}/u', fn ($m) => 'Mc' . mb_strtoupper(mb_substr($m[0], 2)), $surname);
    }

    /** Clé commune aux écritures d'un même nom : accents, casse, points, ordre des mots, « © » et « .com » ignorés */
    private static function key(string $name): string
    {
        $words = explode(' ', TranslatorMatcher::looseKey(self::bare($name)));
        sort($words);

        return implode(' ', $words);
    }

    private static function bare(string $name): string
    {
        return preg_replace(['/^(?:\(c\)|©)\s*/iu', '/\.com$/i'], '', $name);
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
