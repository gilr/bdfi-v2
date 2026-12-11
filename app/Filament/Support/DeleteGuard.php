<?php

namespace App\Filament\Support;

use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Suppressions Filament (simple, définitive, groupée) protégées contre les clés étrangères :
 * une fiche encore liée ailleurs (ON DELETE RESTRICT, erreur MySQL 1451) n'est pas supprimée,
 * et un message dit par quoi elle est encore utilisée, au lieu de l'exception SQL.
 *
 * Enregistré pour toutes les ressources dans AppServiceProvider::boot().
 */
class DeleteGuard
{
    /** Code MySQL "Cannot delete or update a parent row: a foreign key constraint fails" */
    private const FK_RESTRICT = 1451;

    public static function register(): void
    {
        // isImportant : appliqué après le setUp() de l'action, qui sinon réécrirait action() et hidden()
        foreach ([Actions\DeleteAction::class, Tables\Actions\DeleteAction::class] as $class) {
            $class::configureUsing(fn ($action) => $action->using(fn (Model $record) => self::attempt($record, false)), isImportant: true);
        }
        foreach ([Actions\ForceDeleteAction::class, Tables\Actions\ForceDeleteAction::class] as $class) {
            $class::configureUsing(fn ($action) => $action->using(fn (Model $record) => self::attempt($record, true)), isImportant: true);
        }

        Tables\Actions\DeleteBulkAction::configureUsing(fn ($action) => $action
            ->action(fn (Tables\Actions\BulkAction $action, Collection $records) => self::bulk($action, $records, false)), isImportant: true);
        Tables\Actions\ForceDeleteBulkAction::configureUsing(fn ($action) => $action
            ->action(fn (Tables\Actions\BulkAction $action, Collection $records) => self::bulk($action, $records, true))
            ->hidden(fn (HasTable $livewire) => !self::showsOnlyTrashed($livewire)), isImportant: true);
        Tables\Actions\RestoreBulkAction::configureUsing(fn ($action) => $action
            ->hidden(fn (HasTable $livewire) => !self::showsOnlyTrashed($livewire)), isImportant: true);
    }

    /**
     * Filtre corbeille sur "Uniquement les enregistrements supprimés" (valeur '0' du TrashedFilter ;
     * vide = sans les supprimés, '1' = avec) : seul cas où "Supprimer définitivement" et "Restaurer" en groupe sont proposés.
     */
    private static function showsOnlyTrashed(HasTable $livewire): bool
    {
        $value = $livewire->getTableFilterState(TrashedFilter::class)['value'] ?? null;

        return ($value !== null) && ($value !== '') && !filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Supprime la fiche ; false (avec notification d'erreur si $notify) si elle est encore liée.
     * Transaction : rien n'est gardé de ce que les événements du modèle auraient fait avant l'échec.
     */
    public static function attempt(Model $record, bool $force, bool $notify = true, ?string &$message = null): bool
    {
        try {
            return (bool) DB::transaction(fn () => $force ? $record->forceDelete() : $record->delete());
        } catch (QueryException $e) {
            if (!self::isLinkedRecord($e)) {
                throw $e;
            }
            $message = self::describe($e, $record);
            if ($notify) {
                Notification::make()->danger()->persistent()
                    ->title('Suppression impossible')
                    ->body($message)
                    ->send();
            }
            return false;
        }
    }

    /** Clé étrangère qui empêche la suppression : MySQL 1451, ou SQLite (base des tests) */
    private static function isLinkedRecord(QueryException $e): bool
    {
        return (($e->errorInfo[1] ?? null) === self::FK_RESTRICT)
            || str_contains($e->getMessage(), 'FOREIGN KEY constraint failed');
    }

    private static function bulk(Tables\Actions\BulkAction $action, Collection $records, bool $force): void
    {
        $refused = [];
        $deleted = 0;
        foreach ($records as $record) {
            $message = null;
            if (self::attempt($record, $force, false, $message)) {
                $deleted++;
            } elseif ($message !== null) {
                $refused[] = $message;
            }
        }

        if (!$refused) {
            $action->success();
            return;
        }

        Notification::make()->danger()->persistent()
            ->title(($deleted ? "$deleted fiche(s) supprimée(s), " : '') . count($refused) . ' suppression(s) impossible(s)')
            ->body(implode('<br>', array_map('e', array_slice($refused, 0, 5))) . (count($refused) > 5 ? '<br>...' : ''))
            ->send();
    }

    /** "« Isaac Asimov » est encore utilisé par 2 lauréat(s) (award_winners.author2_id)." */
    public static function describe(QueryException $e, Model $record): string
    {
        $name = $record->getAttributes()['name'] ?? ('n° ' . $record->getKey());
        if (filled($record->getAttributes()['first_name'] ?? null)) {
            $name = $record->getAttributes()['first_name'] . ' ' . $name;
        }

        // ... `base`.`award_winners`, CONSTRAINT `...` FOREIGN KEY (`author2_id`) REFERENCES ...
        if (!preg_match('/`\w+`\.`(\w+)`, CONSTRAINT `\w+` FOREIGN KEY \(`(\w+)`\)/', $e->getMessage(), $m)) {
            return "« $name » est encore lié à d'autres fiches : supprimez d'abord ces liens.";
        }
        [, $table, $column] = $m;

        $count = DB::table($table)->where($column, $record->getKey())->count();
        $label = self::tableLabel($table);

        return "« $name » est encore utilisé par " . ($count ?: 'au moins un') . " $label ($table.$column) : "
            . "modifiez ou supprimez d'abord ce lien.";
    }

    /** Nom français de la table d'après config/revisions.php ('types'), sinon "élément(s)" */
    private static function tableLabel(string $table): string
    {
        foreach (array_keys(config('revisions.types', [])) as $class) {
            if (class_exists($class) && (new $class)->getTable() === $table) {
                return config("revisions.types.$class.type") . '(s)';
            }
        }
        return 'élément(s)';
    }
}
