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
     * @return array<int, array<int, array{name: string, slug: ?string}>>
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
                    'name' => $author->firstNameFirst ?? self::readable($name),
                    'slug' => $author?->is_visible ? $author->slug : null,
                ];
            }
        }

        return $credits;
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
