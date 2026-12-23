<?php

namespace App\Bdfi\Translators;

/**
 * Comparaison de deux libellés de traducteurs, et noms à vérifier d'un libellé importé.
 *
 * Deux libellés désignent la même traduction s'ils ont les mêmes personnes aux mêmes étapes, quels que soient
 * l'écriture (« A, B », « B & A », « DURASTANTI P.-P. ») et l'ordre dans l'étape. Une révision de plus, ou un
 * traducteur différent, est une autre traduction, donc une autre œuvre.
 *
 * Les fiches ne sont chargées qu'une fois, au premier nom à chercher : garder la même instance pour tout un fichier.
 */
final class TranslatorIdentity
{
    private ?TranslatorResolver $resolver = null;

    /** @var array<string, string> libellé => clé */
    private array $keys = [];

    /** Clé d'identité : vide pour un libellé vide, « ? » pour un traducteur inconnu */
    public function key(?string $label): string
    {
        $label = TranslatorLabel::clean((string) $label);
        if ($label === '') {
            return '';
        }

        return $this->keys[$label] ??= $this->build($label);
    }

    public function same(?string $a, ?string $b): bool
    {
        return $this->key($a) === $this->key($b);
    }

    /**
     * Noms de ce libellé à signaler avant un import.
     *
     * @return array<string, string> nom => ce qui se passera
     */
    public function issues(?string $label): array
    {
        $issues = [];
        foreach (TranslatorLabel::parse($label) as $names) {
            foreach ($names as $name) {
                if ($name['unknown']) {
                    continue;
                }
                [$status, $display, $ids, $note] = $this->resolver()->resolve($name);
                $message = match ($status) {
                    TranslatorResolver::FOUND => null,
                    TranslatorResolver::APPROX => "sera rattaché à la fiche n° {$ids[0]}" . ($note ? " ($note)" : ''),
                    TranslatorResolver::AMBIGUOUS => 'plusieurs fiches possibles (n° ' . implode(', ', $ids) . ')',
                    TranslatorResolver::CREATE => 'aucune fiche' . ($note ? " ($note)" : ''),
                    default => 'format non reconnu',
                };
                if ($message !== null) {
                    $issues[$display] = $message;
                }
            }
        }

        return $issues;
    }

    private function build(string $label): string
    {
        $stages = [];
        foreach (TranslatorLabel::parse($label) as $names) {
            $keys = [];
            foreach ($names as $name) {
                if ($name['unknown']) {
                    $keys[] = TranslatorLabel::UNKNOWN;
                    continue;
                }
                [$status, $display, $ids] = $this->resolver()->resolve($name);
                $keys[] = in_array($status, [TranslatorResolver::FOUND, TranslatorResolver::APPROX], true)
                    ? "#{$ids[0]}" : TranslatorMatcher::looseKey($display);
            }
            $keys = array_unique($keys);
            sort($keys);
            $stages[] = implode(' & ', $keys);
        }

        return $stages === [] ? TranslatorLabel::UNKNOWN : implode(' + ', $stages);
    }

    private function resolver(): TranslatorResolver
    {
        return $this->resolver ??= new TranslatorResolver(new TranslatorMatcher());
    }
}
