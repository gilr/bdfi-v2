<?php

namespace App\Bdfi\Reports;

use App\Bdfi\VariantDates;
use App\Enums\TitleVariantType;
use Illuminate\Support\Facades\DB;

/**
 * Textes dont le rattachement parent/variantes est incohérent (un seul parent, "premier" ou "virtuel",
 * toutes les variantes rattachées directement à lui). Sert au rapport "erreurs sur les variantes"
 * et au compteur de la page d'accueil de l'administration.
 */
final class VariantErrors
{
    /**
     * @return array{errors: array<int, string[]>, rank: array<int, int>}
     *         errors : id du texte => libellés de ses erreurs ; rank : id => rang de sa première erreur (la plus grave)
     */
    public static function detect(): array
    {
        $valid = array_map(fn ($c) => $c->value, TitleVariantType::cases());
        $parentTypes = [TitleVariantType::PREMIER->value, TitleVariantType::VIRTUEL->value];
        $in = fn (array $values) => "'" . implode("','", $values) . "'";

        // Par ordre de gravité décroissante : ce même ordre sert à classer les lignes du rapport
        $queries = [
            'Type de variante inconnu' => "SELECT id FROM titles WHERE deleted_at IS NULL AND variant_type NOT IN ({$in($valid)})",
            // Valeur d'attente (ex-« ??? ») : le vrai type reste à déterminer
            'Type « inconnu » à préciser' => "SELECT id FROM titles WHERE deleted_at IS NULL
                AND variant_type = '" . TitleVariantType::INCONNU->value . "'",
            'Parent supprimé' => "SELECT c.id FROM titles c JOIN titles p ON p.id = c.parent_id
                WHERE c.deleted_at IS NULL AND p.deleted_at IS NOT NULL",
            'Parent de lui-même' => "SELECT id FROM titles WHERE deleted_at IS NULL AND parent_id = id",
            'Parent et enfant' => "SELECT t.id FROM titles t WHERE t.deleted_at IS NULL AND t.parent_id <> t.id
                AND t.variant_type IN ({$in($valid)}) AND t.variant_type NOT IN ({$in($parentTypes)})
                AND EXISTS (SELECT 1 FROM titles k WHERE k.parent_id = t.id AND k.id <> t.id AND k.deleted_at IS NULL)",
            'Premier ou virtuel, et enfant' => "SELECT id FROM titles WHERE deleted_at IS NULL AND parent_id IS NOT NULL
                AND parent_id <> id AND variant_type IN ({$in($parentTypes)})",
            'Parent de type variante' => "SELECT t.id FROM titles t WHERE t.deleted_at IS NULL AND t.parent_id IS NULL
                AND t.variant_type IN ({$in($valid)}) AND t.variant_type NOT IN ({$in($parentTypes)})
                AND EXISTS (SELECT 1 FROM titles k WHERE k.parent_id = t.id AND k.deleted_at IS NULL)",
            'Variante sans parent' => "SELECT t.id FROM titles t WHERE t.deleted_at IS NULL AND t.parent_id IS NULL
                AND t.variant_type IN ({$in($valid)}) AND t.variant_type NOT IN ({$in($parentTypes)})
                AND NOT EXISTS (SELECT 1 FROM titles k WHERE k.parent_id = t.id AND k.deleted_at IS NULL)",
        ];

        $errors = [];
        $rank = [];
        $position = 0;
        foreach ($queries as $label => $sql) {
            foreach (DB::select($sql) as $row) {
                $errors[$row->id][] = $label;
                $rank[$row->id] ??= $position;
            }
            $position++;
        }

        // Variante parue avant son parent (dates connues des deux) : présélection par l'année en SQL,
        // puis comparaison précise (mois, trimestre) en PHP. Un épisode de feuilleton est normalement
        // antérieur au texte complet : ce n'est pas une erreur.
        $pairs = DB::select("SELECT c.id, c.copyright_fr AS child_date, p.copyright_fr AS parent_date
            FROM titles c JOIN titles p ON p.id = c.parent_id
            WHERE c.deleted_at IS NULL AND p.deleted_at IS NULL AND c.parent_id <> c.id
            AND c.variant_type <> 'feuilleton'
            AND SUBSTR(c.copyright_fr, 1, 4) <= SUBSTR(p.copyright_fr, 1, 4)"); // SUBSTR (et non LEFT) : compatible MySQL et SQLite (tests)
        foreach ($pairs as $pair) {
            if (VariantDates::isEarlier($pair->child_date, $pair->parent_date)) {
                $errors[$pair->id][] = 'Date fr antérieure à celle du parent (' . $pair->parent_date . ')';
                $rank[$pair->id] ??= $position;
            }
        }

        return ['errors' => $errors, 'rank' => $rank];
    }

    /** Nombre de textes en erreur */
    public static function count(): int
    {
        return count(self::detect()['errors']);
    }
}
