<?php

namespace App\Bdfi\Reports;

use App\Bdfi\Translators\TranslatorLabel;
use App\Bdfi\Translators\TranslatorMatcher;
use Illuminate\Support\Facades\DB;

/**
 * Rapport « à blanc » du rattachement des traducteurs (étape 1 du chantier traducteurs) :
 * ce que donnerait le passage du champ texte titles.translators à des liens vers la table auteurs,
 * sans rien écrire en base.
 *
 * Chaque nom de chaque libellé est cherché dans la table auteurs (voir TranslatorMatcher), tel
 * qu'écrit puis, s'il n'a pas de nom de famille, complété de celui du nom précédent (TranslatorLabel).
 * Les noms sont regroupés par fiche trouvée, ou, pour les fiches à créer, par écriture sans accents :
 * deux écritures d'un même nom apparaissent ainsi sur une seule ligne.
 */
final class TranslatorLinkPreview
{
    public const FOUND = 'found';           // une fiche, correspondance exacte (casse et espaces ignorés)
    public const APPROX = 'approx';         // une fiche, en ignorant aussi les accents : à vérifier
    public const AMBIGUOUS = 'ambiguous';   // plusieurs fiches possibles
    public const CREATE = 'create';         // aucune fiche : une fiche « non auteur » serait créée
    public const ILLEGIBLE = 'illegible';   // aucune fiche, et pas au format « NOM Prénom »

    private const SAMPLES = 3;

    /**
     * @return array{
     *   titles: array<string, int>,
     *   names: array<string, array<int, array>>,
     *   samples: array<int, object>,
     *   authors: array<int, object>
     * }
     *   titles : compteurs d'œuvres ; names : par statut, les lignes (name, spellings, inherited, ids,
     *   titles, translations, revisions, samples) ; samples : œuvres citées en exemple, par id ;
     *   authors : fiches auteurs trouvées, par id.
     */
    public static function build(): array
    {
        $matcher = new TranslatorMatcher();
        $rows = DB::table('titles')->whereNull('deleted_at')
            ->whereNotNull('translators')->where('translators', '<>', '')
            ->orderBy('id')->get(['id', 'translators']);

        $counts = [
            'labelled' => 0,        // œuvres avec un libellé
            'unknown_only' => 0,    // libellé « ? » seulement
            'with_unknown' => 0,    // un « ? » parmi des noms
            'with_revision' => 0,   // au moins une révision
            'with_collab' => 0,     // au moins une étape à plusieurs
            'ready' => 0,           // tous les noms rattachés ou à créer, sans cas à vérifier
            'to_check' => 0,        // au moins un nom ambigu, illisible ou approchant
            'links' => 0,           // liens title_translator qui seraient créés (hors cas ambigus ou illisibles)
        ];
        $groups = [];

        foreach ($rows as $row) {
            $counts['labelled']++;
            $stages = TranslatorLabel::parse($row->translators);
            if ($stages === []) {
                $counts['unknown_only']++;
                continue;
            }
            $counts['with_revision'] += count($stages) > 1 ? 1 : 0;
            $counts['with_collab'] += collect($stages)->contains(fn ($names) => count($names) > 1) ? 1 : 0;

            $hasUnknown = false;
            $toCheck = false;
            $seen = [];
            foreach ($stages as $stage => $names) {
                foreach ($names as $name) {
                    if ($name['unknown']) {
                        $hasUnknown = true;
                        continue;
                    }
                    [$status, $display, $ids, $note] = self::resolve($matcher, $name);
                    // Une fiche trouvée : une ligne par fiche et par statut (une écriture exacte et une
                    // approchante de la même fiche restent distinctes, la seconde étant à vérifier)
                    $groupKey = in_array($status, [self::FOUND, self::APPROX], true)
                        ? "$status:{$ids[0]}"
                        : "$status:" . self::spellingKey($display);
                    $group = &$groups[$groupKey];
                    $group ??= [
                        'status' => $status, 'name' => $display, 'ids' => $ids, 'spellings' => [], 'notes' => [],
                        'inherited' => [], 'titles' => 0, 'translations' => 0, 'revisions' => 0, 'samples' => [],
                    ];
                    $group['spellings'][$name['raw']] = ($group['spellings'][$name['raw']] ?? 0) + 1;
                    if ($note !== null) {
                        $group['notes'][$note] = true;
                    }
                    if ($name['inherited'] !== null && $display === $name['inherited']) {
                        $group['inherited'][$name['raw']] = true;
                    }
                    if (! isset($seen[$groupKey])) {
                        $group['titles']++;
                        if (count($group['samples']) < self::SAMPLES) {
                            $group['samples'][] = $row->id;
                        }
                    }
                    $seen[$groupKey] = true;
                    $group[$stage === 0 ? 'translations' : 'revisions']++;
                    unset($group);

                    if (in_array($status, [self::AMBIGUOUS, self::ILLEGIBLE, self::APPROX], true)) {
                        $toCheck = true;
                    }
                    if (! in_array($status, [self::AMBIGUOUS, self::ILLEGIBLE], true)) {
                        $counts['links']++;
                    }
                }
            }
            $counts['with_unknown'] += $hasUnknown ? 1 : 0;
            $counts[$toCheck ? 'to_check' : 'ready']++;
        }

        $names = array_fill_keys([self::AMBIGUOUS, self::ILLEGIBLE, self::APPROX, self::CREATE, self::FOUND], []);
        foreach ($groups as $group) {
            // Fiche à créer : nommée selon l'écriture la plus fréquente (et non la première rencontrée)
            arsort($group['spellings']);
            if ($group['status'] === self::CREATE && $group['inherited'] === []) {
                $group['name'] = array_key_first($group['spellings']);
            }
            $group['spellings'] = array_keys($group['spellings']);
            $group['notes'] = array_keys($group['notes']);
            $group['inherited'] = array_keys($group['inherited']);
            $names[$group['status']][] = $group;
        }
        foreach ($names as &$list) {
            usort($list, fn ($a, $b) => strcasecmp(TranslatorMatcher::looseKey($a['name']), TranslatorMatcher::looseKey($b['name'])));
        }
        unset($list);

        $sampleIds = collect($names)->flatten(1)->pluck('samples')->flatten()->unique()->all();
        $samples = DB::table('titles')->whereIn('id', $sampleIds)->get(['id', 'name', 'slug', 'translators'])->keyBy('id')->all();

        $authorIds = collect($names)->flatten(1)->pluck('ids')->flatten()->unique()->all();
        $authors = DB::table('authors')->whereIn('id', $authorIds)->get(['id', 'name', 'first_name', 'slug'])->keyBy('id')->all();

        return ['titles' => $counts, 'names' => $names, 'samples' => $samples, 'authors' => $authors];
    }

    /**
     * Clé de regroupement des fiches à créer : sans accents, et pour un prénom en initiales, les seules
     * initiales (« IZABELLE P.-J. » et « IZABELLE P.J. » : une seule fiche)
     */
    private static function spellingKey(string $name): string
    {
        $surname = TranslatorLabel::surname($name);
        $initials = $surname !== null ? TranslatorLabel::initials(trim(mb_substr($name, mb_strlen($surname)))) : null;

        return $initials !== null ? TranslatorMatcher::looseKey($surname) . '|' . $initials : TranslatorMatcher::looseKey($name);
    }

    /**
     * Fiche correspondant à un nom : tel qu'écrit d'abord, puis complété du nom de famille précédent.
     *
     * @param array{raw: string, inherited: ?string} $name
     * @return array{0: string, 1: string, 2: int[], 3: ?string} statut, nom retenu, ids des fiches, raison d'un rattachement à vérifier
     */
    private static function resolve(TranslatorMatcher $matcher, array $name): array
    {
        // 1. Tel qu'écrit, puis complété du nom de famille précédent
        foreach (array_filter([$name['raw'], $name['inherited']]) as $candidate) {
            $match = $matcher->find($candidate);
            if ($match['status'] !== TranslatorMatcher::NONE) {
                $status = match ($match['status']) {
                    TranslatorMatcher::EXACT => self::FOUND,
                    TranslatorMatcher::APPROX => self::APPROX,
                    default => self::AMBIGUOUS,
                };
                $note = $status === self::APPROX ? 'accents ou tirets' : null;

                return [$status, $candidate, $match['ids'], $note];
            }
        }
        $display = $name['inherited'] ?? $name['raw'];

        // 2. Écrit « Prénom Nom » (« Michel Pagel », « Karen DEGRAVE ») : essayé en « NOM Prénom »
        $words = explode(' ', $display);
        if (TranslatorLabel::surname($display) === null && count($words) > 1) {
            $last = array_pop($words);
            $match = $matcher->find(mb_strtoupper($last) . ' ' . implode(' ', $words));
            if ($match['status'] !== TranslatorMatcher::NONE) {
                $status = count($match['ids']) === 1 ? self::APPROX : self::AMBIGUOUS;

                return [$status, $display, $match['ids'], 'écrit Prénom Nom'];
            }
        }

        // 3. Prénom en initiales (« DURASTANTI P.-P. ») : fiches de même nom dont le prénom a ces initiales
        $surname = TranslatorLabel::surname($display);
        $initials = $surname !== null ? TranslatorLabel::initials(trim(mb_substr($display, mb_strlen($surname)))) : null;
        if ($initials !== null) {
            $ids = $matcher->findByInitials($surname, $initials);
            if (count($ids) === 1) {
                return [self::APPROX, $display, $ids, 'prénom en initiales'];
            }
            // Plusieurs fiches possibles (« MARTIN L. ») : on ne présuppose rien, nouvelle fiche
            if ($ids !== []) {
                return [self::CREATE, $display, [], 'prénom en initiales, ' . count($ids) . ' fiches possibles'];
            }
        }

        // 4. Aucune fiche : la fiche à créer prend le nom complet (complété s'il le faut)
        // Nom seul en capitales (« CLARO ») : fiche avec un nom, sans prénom
        if ($surname === null) {
            return TranslatorLabel::isNameOnly($display)
                ? [self::CREATE, $display, [], 'nom seul']
                : [self::ILLEGIBLE, $display, [], null];
        }

        return [self::CREATE, $display, [], $initials !== null ? 'prénom en initiales' : null];
    }
}
