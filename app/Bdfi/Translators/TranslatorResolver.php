<?php

namespace App\Bdfi\Translators;

/**
 * Fiche auteur à laquelle correspond un nom de traducteur découpé par TranslatorLabel : règles communes
 * au rapport à blanc (TranslatorLinkPreview) et au rattachement (TranslatorLinker).
 */
final class TranslatorResolver
{
    public const FOUND = 'found';           // une fiche, correspondance exacte (casse et espaces ignorés)
    public const APPROX = 'approx';         // une fiche, en ignorant aussi les accents : à vérifier
    public const AMBIGUOUS = 'ambiguous';   // plusieurs fiches possibles
    public const CREATE = 'create';         // aucune fiche : une fiche « non auteur » serait créée
    public const ILLEGIBLE = 'illegible';   // aucune fiche, et pas au format « NOM Prénom »

    public function __construct(private TranslatorMatcher $matcher)
    {
    }

    /**
     * Clé de regroupement des fiches à créer : sans accents, et pour un prénom en initiales, les seules
     * initiales (« IZABELLE P.-J. » et « IZABELLE P.J. » : une seule fiche)
     */
    public static function spellingKey(string $name): string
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
    public function resolve(array $name): array
    {
        // 1. Tel qu'écrit, puis complété du nom de famille précédent
        foreach (array_filter([$name['raw'], $name['inherited']]) as $candidate) {
            $match = $this->matcher->find($candidate);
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
            $match = $this->matcher->find(mb_strtoupper($last) . ' ' . implode(' ', $words));
            if ($match['status'] !== TranslatorMatcher::NONE) {
                $status = count($match['ids']) === 1 ? self::APPROX : self::AMBIGUOUS;

                return [$status, $display, $match['ids'], 'écrit Prénom Nom'];
            }
        }

        // 3. Prénom en initiales (« DURASTANTI P.-P. ») : fiches de même nom dont le prénom a ces initiales
        $surname = TranslatorLabel::surname($display);
        $initials = $surname !== null ? TranslatorLabel::initials(trim(mb_substr($display, mb_strlen($surname)))) : null;
        if ($initials !== null) {
            $ids = $this->matcher->findByInitials($surname, $initials);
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
