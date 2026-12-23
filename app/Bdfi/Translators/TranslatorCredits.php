<?php

namespace App\Bdfi\Translators;

use App\Models\Title;

/**
 * Traducteurs d'une œuvre pour l'affichage : le libellé donne les noms et leur ordre, title_translator
 * donne la fiche de chacun.
 */
final class TranslatorCredits
{
    /**
     * @return array<int, array<int, array{id: ?int, name: string, slug: ?string}>>
     *         une entrée par étape (0 = traduction, puis chaque révision). slug : null si le nom n'a pas de
     *         fiche consultable (inconnu, pas encore rattaché, fiche masquée).
     */
    public static function stages(Title $title): array
    {
        $stages = TranslatorLabel::parse($title->translators);
        if ($stages === []) {
            return [];
        }

        $linked = [];
        foreach ($title->translatorAuthors as $author) {
            $linked[$author->pivot->stage . '.' . $author->pivot->order] = $author;
        }

        $credits = [];
        foreach ($stages as $s => $names) {
            foreach ($names as $n => $name) {
                $author = $linked[($s + 1) . '.' . ($n + 1)] ?? null;
                $credits[$s][] = [
                    'id' => $author?->id,
                    'name' => $author->firstNameFirst ?? self::readable($name),
                    'slug' => $author?->is_visible ? $author->slug : null,
                ];
            }
        }

        return $credits;
    }

    /**
     * Libellé donné par les liaisons : chaque personne reliée sous le nom de sa fiche ; un « ? » ou un nom sans
     * fiche reste tel quel. Aucune requête si translatorAuthors est chargé.
     */
    public static function label(Title $title): string
    {
        $stages = TranslatorLabel::parse($title->translators);
        if ($stages === []) {
            return (string) $title->translators;
        }

        $linked = [];
        foreach ($title->translatorAuthors as $author) {
            $linked[$author->pivot->stage . '.' . $author->pivot->order] = TranslatorEditor::labelName($author);
        }

        return implode(' + ', array_map(
            fn ($names, $s) => implode(' & ', array_map(
                fn ($name, $n) => $linked[($s + 1) . '.' . ($n + 1)] ?? $name['inherited'] ?? $name['raw'], $names, array_keys($names))),
            $stages, array_keys($stages)));
    }

    /**
     * Part d'une personne dans la traduction d'une œuvre, pour sa page.
     *
     * @param int[] $ids la fiche de la personne, et celles de ses signatures
     * @return array{revision: bool, as: string, with: array, original: array}
     *         as : nom sous lequel elle a signé ; with : ceux qui ont travaillé avec elle à la même étape ;
     *         original : si elle a révisé, les traducteurs d'origine (« ? » seuls : liste vide)
     */
    public static function role(Title $title, array $ids): array
    {
        $stages = self::stages($title);
        foreach ($stages as $s => $names) {
            $mine = array_filter($names, fn ($name) => in_array($name['id'], $ids, true));
            if ($mine !== []) {
                return [
                    'revision' => $s > 0,
                    'as' => reset($mine)['name'],
                    'with' => array_values(array_diff_key($names, $mine)),
                    'original' => $s > 0 ? array_values(array_filter($stages[0], fn ($name) => $name['name'] !== TranslatorLabel::UNKNOWN)) : [],
                ];
            }
        }

        return ['revision' => false, 'as' => '', 'with' => [], 'original' => []];
    }

    /** « NOM Prénom » du libellé, écrit « Prénom Nom » */
    private static function readable(array $name): string
    {
        $text = $name['inherited'] ?? $name['raw'];
        if ($name['unknown'] || ! TranslatorLabel::hasSurnameWord($text)) {
            return $text;
        }
        $parts = TranslatorLinker::attributes([$text => 1]);

        return $parts === null ? $text : trim($parts['first_name'] . ' ' . $parts['name']);
    }
}
