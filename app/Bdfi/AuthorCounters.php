<?php

namespace App\Bdfi;

use Illuminate\Support\Facades\DB;

/**
 * Compteurs des fiches auteurs : authors.titles_count (œuvres, via author_title) et
 * authors.translations_count (traductions et révisions, via title_translator).
 *
 * Une œuvre compte une fois par personne, si ni la liaison ni l'œuvre ne sont supprimées.
 * Une fiche « non auteur » (is_author faux) devient auteur dès qu'elle a une œuvre ; c'est définitif.
 *
 * Écriture directe en SQL : ni historique, ni changement de updated_at (les compteurs sont déduits, pas saisis).
 * Les écarts éventuels (écriture oubliée, modification directe en base) se voient et se corrigent avec
 * l'outil d'administration « Recompter les œuvres et traductions des auteurs ».
 */
final class AuthorCounters
{
    private const TITLES = "(SELECT COUNT(DISTINCT l.title_id) FROM author_title l
        JOIN titles t ON t.id = l.title_id AND t.deleted_at IS NULL
        WHERE l.author_id = authors.id AND l.deleted_at IS NULL)";

    private const TRANSLATIONS = "(SELECT COUNT(DISTINCT l.title_id) FROM title_translator l
        JOIN titles t ON t.id = l.title_id AND t.deleted_at IS NULL
        WHERE l.author_id = authors.id AND l.deleted_at IS NULL)";

    /** Recalcule les compteurs de ces fiches (appelé après chaque ajout ou retrait de liaison) */
    public static function refresh(iterable $authorIds): void
    {
        $ids = collect($authorIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            return;
        }

        foreach (array_chunk($ids, 500) as $chunk) {
            self::update($chunk);
        }
    }

    /** Recalcule les compteurs des auteurs et traducteurs d'une œuvre */
    public static function refreshTitle(int $titleId): void
    {
        self::refresh(self::authorsOfTitles([$titleId]));
    }

    /** Fiches reliées à ces œuvres, comme auteur ou comme traducteur (liaisons supprimées comprises) */
    public static function authorsOfTitles(array $titleIds): array
    {
        return DB::table('author_title')->whereIn('title_id', $titleIds)->pluck('author_id')
            ->merge(DB::table('title_translator')->whereIn('title_id', $titleIds)->pluck('author_id'))
            ->unique()->values()->all();
    }

    /** Recalcule toutes les fiches ; renvoie le nombre de fiches modifiées */
    public static function refreshAll(): int
    {
        return self::update(null);
    }

    /**
     * Fiches dont un compteur ou l'indicateur « auteur » n'est pas juste, sans rien modifier.
     *
     * @return array<int, object{id: int, name: string, first_name: ?string, slug: ?string, is_author: int,
     *     titles_count: int, translations_count: int, titles_expected: int, translations_expected: int}>
     */
    public static function differences(): array
    {
        $titles = self::TITLES;
        $translations = self::TRANSLATIONS;

        return DB::table(DB::raw("(SELECT id, name, first_name, slug, is_author, titles_count, translations_count,
                {$titles} AS titles_expected, {$translations} AS translations_expected
                FROM authors WHERE deleted_at IS NULL) AS c"))
            ->whereColumn('titles_count', '<>', 'titles_expected')
            ->orWhereColumn('translations_count', '<>', 'translations_expected')
            ->orWhere(fn ($q) => $q->where('titles_expected', '>', 0)->where('is_author', 0))
            ->orderBy('name')->orderBy('first_name')
            ->get()->all();
    }

    /**
     * Comptage groupé (deux requêtes), puis écriture des seules fiches dont une valeur change.
     *
     * @param int[]|null $ids null : toutes les fiches
     */
    private static function update(?array $ids): int
    {
        $titles = self::count('author_title', $ids);
        $translations = self::count('title_translator', $ids);

        $changes = [];
        $authors = DB::table('authors')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->get(['id', 'is_author', 'titles_count', 'translations_count']);
        foreach ($authors as $author) {
            $new = [$titles[$author->id] ?? 0, $translations[$author->id] ?? 0, $author->is_author || isset($titles[$author->id])];
            if ($new !== [(int) $author->titles_count, (int) $author->translations_count, (bool) $author->is_author]) {
                $changes[json_encode($new)][] = $author->id;
            }
        }

        $changed = 0;
        foreach ($changes as $values => $authorIds) {
            [$titlesCount, $translationsCount, $isAuthor] = json_decode($values);
            foreach (array_chunk($authorIds, 500) as $chunk) {
                $changed += DB::table('authors')->whereIn('id', $chunk)->update([
                    'titles_count' => $titlesCount, 'translations_count' => $translationsCount, 'is_author' => $isAuthor,
                ]);
            }
        }

        return $changed;
    }

    /** @return array<int, int> id de la fiche => nombre d'œuvres non supprimées reliées par cette table */
    private static function count(string $table, ?array $ids): array
    {
        return DB::table("$table AS l")->join('titles AS t', 't.id', '=', 'l.title_id')
            ->whereNull('l.deleted_at')->whereNull('t.deleted_at')
            ->when($ids !== null, fn ($q) => $q->whereIn('l.author_id', $ids))
            ->groupBy('l.author_id')
            ->selectRaw('l.author_id, COUNT(DISTINCT l.title_id) AS n')
            ->pluck('n', 'author_id')->map(fn ($n) => (int) $n)->all();
    }
}
