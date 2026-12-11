<?php

namespace App\Filament\Support;

use App\Livewire\RecordRevisions;
use App\Models\User;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Livewire;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Historique d'une fiche dans Filament (page "voir" seulement) :
 *  - trois lignes compactes : création, dernière mise à jour, suppression éventuelle ;
 *  - en dessous, les modifications enregistrées (package revisionable), paginées.
 *
 * Utilisation : RecordHistory::section() dans un formulaire, RecordHistory::tab() dans des onglets.
 */
class RecordHistory
{
    public static function section(string $label = 'Historique de la fiche / donnée'): Section
    {
        return Section::make($label)
            ->schema(static::schema())
            ->visibleOn('view')
            ->collapsed();
    }

    public static function tab(string $label = 'Historique'): Tab
    {
        return Tab::make($label)
            ->schema(static::schema())
            ->visibleOn('view');
    }

    /** @return array<Component> */
    public static function schema(): array
    {
        return [
            Placeholder::make('record_history_summary')
                ->hiddenLabel()
                ->content(fn (?Model $record) => $record ? static::summary($record) : null),
            Livewire::make(RecordRevisions::class)
                ->key('record-revisions')
                ->lazy(),
        ];
    }

    /**
     * "Créée par X le ...", "Mise à jour par Y le ...", "Supprimée par Z le ..." (si en corbeille).
     */
    public static function summary(Model $record): HtmlString
    {
        $attributes = $record->getAttributes();
        $lines = [
            ['Créée',        $attributes['created_by'] ?? null, $record->created_at ?? null],
            ['Mise à jour',  $attributes['updated_by'] ?? null, $record->updated_at ?? null],
        ];
        if (!empty($attributes['deleted_at'])) {
            $lines[] = ['Supprimée', $attributes['deleted_by'] ?? null, $record->deleted_at];
        }

        $html = '';
        foreach ($lines as [$verb, $userId, $date]) {
            $text = e($verb);
            $text .= $userId ? ' par <strong>' . e(static::userName((int) $userId)) . '</strong>' : '';
            $text .= $date ? ' le ' . e(static::date($date)) : '';
            $html .= "<div>$text</div>";
        }

        return new HtmlString("<div class='text-sm leading-6'>$html</div>");
    }

    public static function userName(?int $id): string
    {
        if (!$id) {
            return '?';
        }

        // Cache le temps de la requête seulement (store "array")
        return cache()->store('array')->rememberForever(
            "record-history-user-$id",
            fn () => User::withTrashed()->find($id)?->name ?? "utilisateur n° $id"
        );
    }

    public static function date($date): string
    {
        return Carbon::parse($date)->translatedFormat('D j M Y à G:i');
    }
}
