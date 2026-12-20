<?php

namespace App\Bdfi\Translators;

/**
 * Découpage d'un libellé de traducteurs (champ texte titles.translators).
 *
 * Syntaxe :
 *  - « + » sépare les étapes : la traduction d'origine, puis chaque révision successive ;
 *  - « & », « et » et la virgule séparent les traducteurs d'une même étape (collaboration) ;
 *  - « ? » désigne un traducteur inconnu.
 *
 * Exemple : « HILLING Simone & GOIMARD Jacques + DURASTANTI Pierre-Paul »
 *   → étape 1 : HILLING Simone, GOIMARD Jacques ; étape 2 (révision) : DURASTANTI Pierre-Paul.
 *
 * Un nom sans nom de famille en capitales (« CIMENT Jeannine et Michel ») reprend celui du nom
 * précédent de la même étape : c'est presque toujours un couple ou une fratrie. Le nom tel qu'écrit
 * est gardé (raw) : un nom collectif comme « Quarante-Deux » peut exister tel quel en table auteurs.
 */
final class TranslatorLabel
{
    public const UNKNOWN = '?';

    /**
     * @return array<int, array<int, array{raw: string, inherited: ?string, unknown: bool}>>
     *         une entrée par étape (index 0 = traduction, 1 = première révision...), chacune la liste de ses noms.
     *         inherited : le nom complété du nom de famille précédent, ou null si le nom en a un.
     *         Libellé vide ou seulement « ? » : tableau vide.
     */
    public static function parse(?string $label): array
    {
        $label = self::clean($label ?? '');
        if ($label === '' || self::isUnknown($label)) {
            return [];
        }

        $stages = [];
        foreach (preg_split('/\s*\+\s*/u', $label) as $stageLabel) {
            $names = [];
            $surname = null;
            foreach (preg_split('/\s*[,&]\s*|\s+et\s+/u', $stageLabel) as $raw) {
                // Point isolé laissé en fin de nom (« CALIFANO Claude . ») : retiré ; « P.-P. » reste
                $raw = preg_replace('/\s+\.$/u', '', self::clean($raw));
                if ($raw === '') {
                    continue;
                }
                if (self::isUnknown($raw)) {
                    $names[] = ['raw' => self::UNKNOWN, 'inherited' => null, 'unknown' => true];
                    continue;
                }
                // Seul un nom sans aucun mot en capitales hérite (« Michel ») ; un nom de famille seul
                // (« KOZAKIEWICZ ») n'hérite pas
                $own = self::surname($raw);
                $inherited = (! self::hasSurnameWord($raw) && $surname !== null) ? "$surname $raw" : null;
                $surname = $own ?? $surname;
                $names[] = ['raw' => $raw, 'inherited' => $inherited, 'unknown' => false];
            }
            if ($names !== []) {
                $stages[] = $names;
            }
        }

        return $stages;
    }

    /** Espaces multiples réduits, bords retirés */
    public static function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** « ? », « ?? »... */
    public static function isUnknown(string $text): bool
    {
        return preg_match('/^\?+$/u', $text) === 1;
    }

    /**
     * Nom de famille en tête : les premiers mots en capitales (« DE LA FUENTE Pedro »), s'ils sont suivis
     * d'au moins un autre mot. Null si le nom n'en a pas (« Michel », « Quarante-Deux », « KOZAKIEWICZ »).
     */
    public static function surname(string $name): ?string
    {
        $words = explode(' ', $name);
        $caps = [];
        foreach ($words as $word) {
            if (! self::isSurnameWord($word)) {
                break;
            }
            $caps[] = $word;
        }

        return ($caps !== [] && count($caps) < count($words)) ? implode(' ', $caps) : null;
    }

    /**
     * Nom sans prénom, entièrement en capitales (« CLARO », « STUDIO MAKMA », « L'ÉPAULE D'ORION ») :
     * la fiche n'aura qu'un nom.
     */
    public static function isNameOnly(string $name): bool
    {
        foreach (explode(' ', $name) as $word) {
            if (! self::isSurnameWord($word)) {
                return false;
            }
        }

        return true;
    }

    /** Le nom contient au moins un mot en capitales */
    public static function hasSurnameWord(string $name): bool
    {
        foreach (explode(' ', $name) as $word) {
            if (self::isSurnameWord($word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mot en capitales : au moins deux lettres, aucune minuscule non accentuée, pas d'initiale (point).
     * Les accentuées minuscules sont admises : l'import a laissé des « HéBERT », « PRéMONVILLE ».
     * Préfixe « Mc » ou « Mac » admis (« McGREGOR »).
     */
    public static function isSurnameWord(string $word): bool
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $word);

        // Un point final après un vrai nom (« POSTIF. ») est une faute de frappe, pas une initiale
        $dots = substr_count($word, '.');
        $initialDot = $dots > 1 || ($dots === 1 && (! str_ends_with($word, '.') || mb_strlen($letters) < 3));

        return mb_strlen($letters) > 1
            && ! $initialDot
            && preg_match('/^(?:Mc|Mac)?[^a-z]*$/u', $word) === 1
            && preg_match('/[A-Z]/u', $word) === 1;
    }

    /**
     * Prénom fait seulement d'initiales (« P.-P. », « A.J.B. », « M.-C. ») : les lettres en capitales
     * (« PP », « AJB »), ou null si ce n'en sont pas.
     */
    public static function initials(string $firstName): ?string
    {
        // Chaque répétition consomme une capitale : pas de retour arrière exponentiel
        if (preg_match('/^\p{Lu}\.?(?:[\s\-]*\p{Lu}\.?)*$/u', $firstName) !== 1 || ! str_contains($firstName, '.')) {
            return null;
        }

        return preg_replace('/[^\p{Lu}]/u', '', $firstName);
    }
}
