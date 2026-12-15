<?php

namespace App\Livewire;

use App\Bdfi\TitleMerger;
use App\Models\Title;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Fusion de textes en doublon (lien depuis le rapport des doublons : ?titres=12,34) : choix du texte conservé,
 * puis, champ par champ quand les textes diffèrent, de la valeur à garder. Réservé aux administrateurs.
 */
class TitleMerge extends Component
{
    /** @var int[] */
    public array $ids = [];
    public ?int $keptId = null;
    /** @var array<string, string> valeur retenue par champ */
    public array $chosen = [];
    public string $addId = '';

    public string $notice = '';
    public string $error = '';
    /** @var string[] */
    public array $notes = [];

    // Obligatoire pour interdire les bots pirateurs
    protected static $middlewares = [
        'auth.bdfiadmin',
        'admin.maintenance',
    ];

    public function mount(): void
    {
        $ids = array_filter(explode(',', (string) request('titres')), 'ctype_digit');
        $this->ids = Title::whereIn('id', array_map('intval', $ids))->orderBy('id')->pluck('id')->all();
        if ($this->ids) {
            $this->keep($this->ids[0]);
        }
    }

    public function keep(int $id): void
    {
        if (in_array($id, $this->ids, true)) {
            $this->keptId = $id;
            $this->chosen = TitleMerger::defaults(TitleMerger::values($this->titles()), $id);
        }
    }

    public function add(): void
    {
        $this->resetMessages();
        $id = (int) $this->addId;
        if (! Title::find($id)) {
            $this->error = "Texte #{$this->addId} introuvable.";

            return;
        }
        if (! in_array($id, $this->ids, true)) {
            $this->ids[] = $id;
            sort($this->ids);
        }
        $this->addId = '';
        $this->keep($this->keptId ?? $id);
    }

    public function remove(int $id): void
    {
        $this->resetMessages();
        $this->ids = array_values(array_diff($this->ids, [$id]));
        $this->keep($this->keptId === $id ? ($this->ids[0] ?? 0) : $this->keptId);
        if (! $this->ids) {
            $this->keptId = null;
        }
    }

    public function merge(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);
        $this->resetMessages();

        $titles = $this->titles();
        $kept = $titles->firstWhere('id', $this->keptId);
        if (! $kept || $titles->count() < 2) {
            $this->error = 'Il faut au moins deux textes, dont celui à conserver.';

            return;
        }

        $values = TitleMerger::values($titles);
        // Seules les valeurs effectivement proposées sont acceptées
        $retained = [];
        foreach ($values as $field => $byValue) {
            $value = $this->chosen[$field] ?? '';
            $retained[$field] = array_key_exists($value, $byValue) ? $value : (string) array_key_first($byValue);
        }

        $removed = $titles->where('id', '<>', $kept->id)->values();
        $this->notes = TitleMerger::merge($kept, $removed, $retained);
        $this->notice = 'Fusion effectuée : ' . $removed->count() . ' texte(s) supprimé(s) ('
            . $removed->map(fn ($t) => "#{$t->id}")->implode(', ') . "), tout est désormais rattaché au texte #{$kept->id}.";
        $this->ids = [$kept->id];
    }

    private function resetMessages(): void
    {
        $this->notice = '';
        $this->error = '';
        $this->notes = [];
    }

    /** @return Collection<int, Title> */
    private function titles(): Collection
    {
        return Title::with('authors')->withCount(['publications', 'cycles', 'variants', 'episodes'])
            ->whereIn('id', $this->ids)->orderBy('id')->get();
    }

    public function render()
    {
        $titles = $this->titles();
        $awards = DB::table('award_winners')->whereIn('title_id', $this->ids)->whereNull('deleted_at')
            ->selectRaw('title_id, COUNT(*) AS n')->groupBy('title_id')->pluck('n', 'title_id');
        $values = TitleMerger::values($titles);

        return view('livewire.title-merge', [
            'titles' => $titles,
            'awards' => $awards,
            'values' => $values,
            'fields' => TitleMerger::FIELDS,
            'canMerge' => (bool) auth()->user()?->hasAdminRole(),
        ]);
    }
}
