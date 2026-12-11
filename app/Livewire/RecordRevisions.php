<?php

namespace App\Livewire;

use App\Filament\Support\RecordHistory;
use App\Support\RevisionPresenter;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Liste paginée des modifications d'une fiche (Filament, section Historique).
 */
class RecordRevisions extends Component
{
    use WithPagination;

    public const PER_PAGE = 10;

    public ?Model $record = null;

    public function placeholder(): string
    {
        return '<div class="text-sm text-gray-500">Chargement de l\'historique...</div>';
    }

    public function render()
    {
        $page = null;
        $entries = collect();

        if ($this->record) {
            $page = RevisionPresenter::queryForModel($this->record)
                ->paginate(self::PER_PAGE, pageName: 'historique');
            $entries = (new RevisionPresenter)->present($page->items());
        }

        return view('livewire.record-revisions', [
            'page'    => $page,
            'entries' => $entries,
            'user'    => fn (?int $id) => RecordHistory::userName($id),
            'date'    => fn ($date) => RecordHistory::date($date),
        ]);
    }
}
