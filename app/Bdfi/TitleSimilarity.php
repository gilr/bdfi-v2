<?php

namespace App\Bdfi;

use App\Enums\TitleType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rapprochement des textes qui pourraient n'être qu'une seule œuvre : textes d'un même auteur (ou d'auteurs
 * reliés par la relation référence / signature), non rattachés au même parent, et qui ont :
 *  - le même titre français, à l'article initial près, quand l'un au moins n'a pas de titre VO ;
 *  - le même titre VO sinon.
 * Les titres, titres VO et traducteurs sont comparés sans tenir compte de la casse, des accents et de la ponctuation.
 *
 * Chaque paire est ensuite classée :
 *  - doublon certain : rien ne diffère ;
 *  - doublon probable : rien ne diffère, mais une information manque d'un côté (traducteur, titre VO...) ;
 *  - variante : un élément diffère (titre, article compris, signature, traducteur, traduction révisée) ;
 *  - date VO seule différente : révision par l'auteur, ou erreur de date.
 * Sont écartés : un recueil et le texte homonyme qu'il contient, et les volumes d'un roman découpé.
 */
final class TitleSimilarity
{
    public const CERTAIN = 'certain';
    public const PROBABLE = 'probable';
    public const VARIANT = 'variant';
    public const VO_DATE = 'vo_date';

    /** Types trop génériques pour que deux homonymes soient a priori la même œuvre (« Préface »...) */
    private const IGNORED_TYPES = [
        TitleType::PREFACE, TitleType::POSTFACE, TitleType::SECTION, TitleType::MAGAZINE,
        TitleType::BIBLIO, TitleType::BIO, TitleType::ARTICLE,
    ];

    /** Types qui regroupent d'autres textes : un recueil porte souvent le titre d'une de ses nouvelles */
    private const CONTAINER_TYPES = [TitleType::RECUEIL, TitleType::ANTHO, TitleType::OMNIBUS, TitleType::CHRONIQUES];

    /** Volumes d'un roman découpé (« X - Tome 1 », « X - 2 », « X - L'intégrale »), sur titre normalisé */
    private const VOLUME = '/\b(tome|vol|volume|partie|integrale)\b|\s\d+\s*$/';

    private array $titles = [];
    private array $authors = [];
    private array $signatures = [];

    /**
     * Groupes de textes d'une ou plusieurs catégories (composantes connexes : si A~B et B~C, un seul groupe).
     *
     * @param  string[]  $categories
     * @return array<int, array{ids: int[], categories: string[], differences: string[], gaps: string[]}>
     */
    public static function groups(array $categories): array
    {
        $pairs = array_filter((new self)->pairs(), fn ($pair) => in_array($pair['category'], $categories, true));

        $parent = [];
        $find = function (int $id) use (&$parent, &$find): int {
            $parent[$id] ??= $id;
            return $parent[$id] === $id ? $id : ($parent[$id] = $find($parent[$id]));
        };
        foreach ($pairs as $pair) {
            $parent[$find($pair['a'])] = $find($pair['b']);
        }

        $groups = [];
        foreach ($pairs as $pair) {
            $group = &$groups[$find($pair['a'])];
            $group['ids'] = array_merge($group['ids'] ?? [], [$pair['a'], $pair['b']]);
            foreach (['categories' => [$pair['category']], 'differences' => $pair['differences'], 'gaps' => $pair['gaps']] as $key => $values) {
                $group[$key] = array_merge($group[$key] ?? [], $values);
            }
            unset($group);
        }
        foreach ($groups as &$group) {
            foreach ($group as &$values) {
                $values = array_values(array_unique($values));
                sort($values);
            }
            unset($values);
        }

        return array_values($groups);
    }

    /**
     * Toutes les paires rapprochées, classées.
     *
     * @return array<int, array{a: int, b: int, category: string, differences: string[], gaps: string[]}>
     */
    public function pairs(): array
    {
        $this->load();

        $byName = [];
        $byVo = [];
        foreach ($this->titles as $title) {
            $byName[preg_replace('/^(le|la|les|l|un|une|des|d)\s+/', '', $title->norm_name)][] = $title;
            if ($title->norm_vo !== null) {
                $byVo[$title->norm_vo][] = $title;
            }
        }

        $pairs = [];
        $seen = [];
        $compareAll = function (array $list, bool $byTitle) use (&$pairs, &$seen) {
            $count = count($list);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    [$a, $b] = $list[$i]->id < $list[$j]->id ? [$list[$i], $list[$j]] : [$list[$j], $list[$i]];
                    // Même titre français : seulement si l'un au moins n'a pas de titre VO (sinon rapprochés par le titre VO)
                    if (($byTitle && $a->norm_vo !== null && $b->norm_vo !== null) || isset($seen[$a->id][$b->id])) {
                        continue;
                    }
                    $seen[$a->id][$b->id] = true;
                    if ($pair = $this->compare($a, $b)) {
                        $pairs[] = $pair;
                    }
                }
            }
        };
        foreach ($byName as $list) {
            $compareAll($list, true);
        }
        foreach ($byVo as $list) {
            $compareAll($list, false);
        }

        return $pairs;
    }

    private function load(): void
    {
        $ignored = array_map(fn ($type) => $type->value, self::IGNORED_TYPES);
        $this->titles = DB::table('titles')->whereNull('deleted_at')->whereNotIn('type', $ignored)
            ->get(['id', 'name', 'type', 'parent_id', 'title_vo', 'copyright', 'translators'])
            ->each(function ($title) {
                $title->root = $title->parent_id ?: $title->id;
                $title->norm_name = self::normalize($title->name);
                $title->norm_vo = self::isMissing($title->title_vo) ? null : self::normalize($title->title_vo);
                $title->year_vo = self::isMissing($title->copyright) ? null : substr($title->copyright, 0, 4);
                $title->translator_set = self::people($title->translators);
            })
            ->all();

        foreach (DB::table('author_title')->whereNull('deleted_at')->get(['author_id', 'title_id']) as $row) {
            $this->authors[$row->title_id][$row->author_id] = $row->author_id;
        }
        foreach ($this->authors as &$set) {
            sort($set);
        }
        unset($set);
        foreach (DB::table('signatures')->whereNull('deleted_at')->get(['author_id', 'signature_id']) as $row) {
            $this->signatures[$row->author_id][$row->signature_id] = true;
            $this->signatures[$row->signature_id][$row->author_id] = true;
        }
    }

    /** @return array{a: int, b: int, category: string, differences: string[], gaps: string[]}|null */
    private function compare(object $a, object $b): ?array
    {
        if ($a->root === $b->root) {
            return null;
        }
        $authorsA = $this->authors[$a->id] ?? [];
        $authorsB = $this->authors[$b->id] ?? [];
        if (! $authorsA || ! $authorsB) {
            return null; // texte sans auteur : rien ne permet de rapprocher
        }
        $authors = self::compareSets($authorsA, $authorsB);
        if ($authors === 'different' && ! $this->linked($authorsA, $authorsB)) {
            return null;
        }
        $containerA = in_array(TitleType::tryFrom($a->type), self::CONTAINER_TYPES, true);
        $containerB = in_array(TitleType::tryFrom($b->type), self::CONTAINER_TYPES, true);
        if ($containerA xor $containerB) {
            return null; // un recueil et le texte homonyme qu'il contient
        }

        $differences = [];
        $gaps = [];
        if ($a->norm_name !== $b->norm_name) {
            if ($a->norm_vo !== null && $b->norm_vo !== null
                && (preg_match(self::VOLUME, $a->norm_name) || preg_match(self::VOLUME, $b->norm_name))) {
                return null; // volumes d'un roman découpé
            }
            $differences[] = 'titre';
        }
        if ($authors === 'subset') {
            $gaps[] = 'auteurs';
        } elseif ($authors === 'different') {
            $differences[] = 'signature';
        }
        if ($a->type !== $b->type) {
            $gaps[] = 'type';
        }

        if ($a->norm_vo !== null && $b->norm_vo !== null) {
            if (! $a->translator_set || ! $b->translator_set) {
                if ($a->translator_set || $b->translator_set) {
                    $gaps[] = 'traducteur';
                }
            } else {
                $translators = self::compareSets($a->translator_set, $b->translator_set);
                if ($translators === 'subset') {
                    $differences[] = 'traduction révisée';
                } elseif ($translators === 'different') {
                    $differences[] = 'traducteur';
                }
            }
            if ($a->year_vo === null || $b->year_vo === null) {
                if ($a->year_vo !== $b->year_vo) {
                    $gaps[] = 'date VO';
                }
            } elseif ($a->year_vo !== $b->year_vo) {
                $differences[] = 'date VO';
            }
        } elseif ($a->norm_vo !== null || $b->norm_vo !== null) {
            $gaps[] = 'titre VO';
        }

        $category = match (true) {
            ! $differences && ! $gaps => self::CERTAIN,
            ! $differences => self::PROBABLE,
            $differences === ['date VO'] => self::VO_DATE,
            default => self::VARIANT,
        };

        return ['a' => $a->id, 'b' => $b->id, 'category' => $category, 'differences' => $differences, 'gaps' => $gaps];
    }

    /** Un auteur commun, ou deux auteurs reliés par la relation référence / signature */
    private function linked(array $authorsA, array $authorsB): bool
    {
        if (array_intersect($authorsA, $authorsB)) {
            return true;
        }
        foreach ($authorsA as $x) {
            foreach ($authorsB as $y) {
                if (isset($this->signatures[$x][$y])) {
                    return true;
                }
            }
        }

        return false;
    }

    /** same, subset (l'un inclus dans l'autre), ou different */
    private static function compareSets(array $a, array $b): string
    {
        if ($a == $b) {
            return 'same';
        }
        if ($a && $b && (! array_diff($a, $b) || ! array_diff($b, $a))) {
            return 'subset';
        }

        return 'different';
    }

    /** Minuscules, sans accents, ponctuation et tirets remplacés par des espaces */
    public static function normalize(?string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii((string) $value))));
    }

    /** Valeur absente ou incertaine (« ? ») */
    private static function isMissing(?string $value): bool
    {
        return $value === null || trim($value) === '' || str_contains($value, '?');
    }

    /** Noms de traducteurs (séparés par + & , / ou « et »), normalisés et triés */
    private static function people(?string $value): array
    {
        $names = array_unique(array_filter(array_map([self::class, 'normalize'], preg_split('/[+&,\/]| et /u', (string) $value))));
        sort($names);

        return $names;
    }
}
