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
            self::update('id IN (' . implode(',', $chunk) . ')');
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

    private static function update(?string $where): int
    {
        $titles = self::TITLES;
        $translations = self::TRANSLATIONS;
        $where = $where !== null ? " AND {$where}" : '';

        // Seules les fiches dont une valeur change sont écrites
        $changed = DB::update("UPDATE authors SET titles_count = {$titles}, translations_count = {$translations}
            WHERE (titles_count <> {$titles} OR translations_count <> {$translations}){$where}");
        $changed += DB::update("UPDATE authors SET is_author = 1 WHERE is_author = 0 AND titles_count > 0{$where}");

        return $changed;
    }
}
