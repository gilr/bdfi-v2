<?php

namespace App\Filament\Support;

use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Réglages communs à toutes les tables Filament (ressources et onglets de relation).
 *
 * Enregistré dans AppServiceProvider::boot().
 */
class TableDefaults
{
    public static function register(): void
    {
        // Retour à la liste après voir / modifier : filtres, recherches et tri conservés (session, par table)
        Table::configureUsing(fn (Table $table) => $table
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistColumnSearchesInSession()
            ->persistSortInSession());

        // Fiche supprimée (filtre "avec les supprimés") : icône poubelle rouge après le nom.
        // Une colonne qui définit sa propre icône la garde (réglage de la ressource appliqué ensuite).
        TextColumn::configureUsing(fn (TextColumn $column) => $column
            ->icon(fn (TextColumn $column, ?Model $record) => self::marksTrashed($column, $record) ? 'heroicon-m-trash' : null)
            ->iconColor(fn (TextColumn $column, ?Model $record) => self::marksTrashed($column, $record) ? 'danger' : null)
            ->iconPosition(fn (TextColumn $column, ?Model $record) => self::marksTrashed($column, $record) ? IconPosition::After : null));
    }

    /** Ligne d'une fiche supprimée, et colonne qui porte l'icône dans sa table */
    private static function marksTrashed(TextColumn $column, ?Model $record): bool
    {
        return $record !== null
            && method_exists($record, 'trashed')
            && $record->trashed()
            && $column->getName() === self::markedColumnName($column->getTable());
    }

    /**
     * Colonne qui porte l'icône : la colonne "name" si la table en a une,
     * sinon la première colonne texte. Calculée une fois par table.
     */
    private static function markedColumnName(Table $table): ?string
    {
        // WeakMap : pas de confusion entre deux tables successives qui réutiliseraient le même identifiant d'objet
        static $cache = null;
        $cache ??= new \WeakMap();
        $key = $table;

        if (!isset($cache[$key])) {
            $textColumns = array_filter($table->getColumns(), fn ($c) => $c instanceof TextColumn);
            $first = reset($textColumns);
            $cache[$key] = isset($textColumns['name']) ? 'name' : ($first ? $first->getName() : '');
        }

        return $cache[$key] ?: null;
    }
}
