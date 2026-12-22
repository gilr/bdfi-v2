<?php

namespace App\Bdfi;

use App\Models\Title;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fusion de textes en doublon : un seul texte est conservé, tout ce qui pointait vers les autres est redirigé
 * vers lui (sommaires des publications, auteurs, cycles, prix, variantes, articles et documents), puis les
 * autres sont supprimés (corbeille), avec le numéro du texte conservé dans merged_into_id pour rediriger leur URL.
 */
final class TitleMerger
{
    /** Champs dont la valeur peut être reprise d'un texte supprimé, libellé affiché */
    public const FIELDS = [
        'name' => 'Titre',
        'type' => 'Type',
        'title_vo' => 'Titre VO',
        'copyright' => 'Date VO',
        'copyright_fr' => 'Date fr',
        'pub_vo' => 'Publication VO',
        'translators' => 'Traducteurs',
        'serial_info' => 'Infos feuilleton',
        'synopsis' => 'Synopsis',
        'information' => 'Information',
        'private' => 'Notes privées',
        'is_novelization' => 'Novélisation',
        'is_genre' => 'Appartenance au genre',
        'genre_stat' => 'Genre (stats)',
        'target_audience' => 'Public',
        'target_age' => 'Âge',
    ];

    /** Morph types possibles d'un texte (articles, documents) */
    private const MORPH_TYPES = [Title::class, 'title'];

    /**
     * Pour chaque champ, les valeurs non vides distinctes des textes (valeur => ids des textes qui l'ont).
     *
     * @param  Collection<int, Title>  $titles
     * @return array<string, array<string, int[]>>
     */
    public static function values(Collection $titles): array
    {
        $values = [];
        foreach (array_keys(self::FIELDS) as $field) {
            foreach ($titles as $title) {
                $value = $title->getRawOriginal($field);
                if ($value !== null && trim((string) $value) !== '') {
                    $values[$field][(string) $value][] = $title->id;
                }
            }
        }

        return $values;
    }

    /**
     * Valeur proposée par défaut pour chaque champ : celle du texte conservé si elle existe, sinon la première
     * trouvée ; pour la date fr, la plus ancienne (première parution française de l'œuvre).
     *
     * @param  array<string, array<string, int[]>>  $values
     * @return array<string, string>
     */
    public static function defaults(array $values, int $keptId): array
    {
        $defaults = [];
        foreach ($values as $field => $byValue) {
            if ($field === 'copyright_fr') {
                $dates = array_filter(array_keys($byValue), fn ($date) => ! str_contains($date, '?'));
                $defaults[$field] = (string) ($dates ? min($dates) : array_key_first($byValue));
                continue;
            }
            $own = array_filter($byValue, fn ($ids) => in_array($keptId, $ids, true));
            $defaults[$field] = (string) ($own ? array_key_first($own) : array_key_first($byValue));
        }

        return $defaults;
    }

    /**
     * Fusionne les textes $removed dans $kept.
     *
     * @param  Collection<int, Title>  $removed
     * @param  array<string, string>  $values  valeur retenue pour chaque champ (voir values())
     * @return string[] remarques à vérifier après coup
     */
    public static function merge(Title $kept, Collection $removed, array $values): array
    {
        $userId = auth()->id();
        $now = now();
        $notes = [];
        // Auteurs et traducteurs des textes fusionnés, relevés avant que leurs liaisons ne bougent
        $authorIds = AuthorCounters::authorsOfTitles($removed->pluck('id')->push($kept->id)->all());

        DB::transaction(function () use ($kept, $removed, $values, $userId, $now, &$notes) {
            foreach ($removed as $title) {
                // Le texte conservé était une variante du texte supprimé : il prend sa place dans l'ensemble
                if ($kept->parent_id === $title->id) {
                    $kept->parent_id = $title->parent_id;
                    $kept->variant_type = $title->getRawOriginal('variant_type');
                    $kept->save();
                }
                if ($title->parent_id && $title->parent_id !== $kept->id && $title->parent_id !== $kept->parent_id) {
                    $notes[] = "Le texte supprimé #{$title->id} était une variante de #{$title->parent_id} : rattachement à vérifier dans le formulaire des variantes.";
                }

                self::moveRows('table_of_content', 'publication_id', $title->id, $kept->id, $userId, $now);
                self::moveRows('cycle_title', 'cycle_id', $title->id, $kept->id, $userId, $now);
                self::moveAuthors($title->id, $kept->id, $userId, $now);

                DB::table('award_winners')->where('title_id', $title->id)
                    ->update(['title_id' => $kept->id, 'updated_by' => $userId, 'updated_at' => $now]);
                foreach (['articles', 'documents'] as $table) {
                    DB::table($table)->whereIn('item_type', self::MORPH_TYPES)->where('item_id', $title->id)
                        ->update(['item_id' => $kept->id, 'updated_by' => $userId, 'updated_at' => $now]);
                }

                // Variantes du texte supprimé : rattachées au parent de l'ensemble du texte conservé
                $root = $kept->parent_id ?: $kept->id;
                Title::where('parent_id', $title->id)->where('id', '<>', $kept->id)->get()
                    ->each(fn (Title $child) => $child->forceFill(['parent_id' => $root])->save());
                // Textes déjà fusionnés dans le texte supprimé : désormais dans le texte conservé
                Title::onlyTrashed()->where('merged_into_id', $title->id)->update(['merged_into_id' => $kept->id]);

                $title->forceFill([
                    'merged_into_id' => $kept->id,
                    'information' => trim($title->information . "\nFusionné dans le texte #{$kept->id}."),
                ])->save();
                $title->delete();
            }

            foreach ($values as $field => $value) {
                if (array_key_exists($field, self::FIELDS)) {
                    $kept->{$field} = $value === '' ? null : $value;
                }
            }
            $kept->save();
        });

        // Les traducteurs du texte conservé suivent son libellé, choisi à la fusion (voir Title::booted)
        AuthorCounters::refresh($authorIds);

        return $notes;
    }

    /** Lignes d'une table pivot avec corbeille : déplacées, ou mises à la corbeille si le texte conservé y est déjà */
    private static function moveRows(string $table, string $key, int $fromId, int $toId, ?int $userId, $now): void
    {
        $existing = DB::table($table)->where('title_id', $toId)->whereNull('deleted_at')->pluck($key)->all();
        foreach (DB::table($table)->where('title_id', $fromId)->whereNull('deleted_at')->get() as $row) {
            if (in_array($row->{$key}, $existing)) {
                DB::table($table)->where('id', $row->id)->update(['deleted_at' => $now, 'deleted_by' => $userId]);
            } else {
                DB::table($table)->where('id', $row->id)->update(['title_id' => $toId, 'updated_by' => $userId, 'updated_at' => $now]);
                $existing[] = $row->{$key};
            }
        }
    }

    /** Auteurs : déplacés, ou supprimés si déjà auteurs du texte conservé (la relation n'utilise pas la corbeille) */
    private static function moveAuthors(int $fromId, int $toId, ?int $userId, $now): void
    {
        $existing = DB::table('author_title')->where('title_id', $toId)->pluck('author_id')->all();
        foreach (DB::table('author_title')->where('title_id', $fromId)->get() as $row) {
            if (in_array($row->author_id, $existing)) {
                DB::table('author_title')->where('id', $row->id)->delete();
            } else {
                DB::table('author_title')->where('id', $row->id)->update(['title_id' => $toId, 'updated_by' => $userId, 'updated_at' => $now]);
                $existing[] = $row->author_id;
            }
        }
    }
}
