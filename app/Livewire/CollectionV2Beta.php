<?php

namespace App\Livewire;

use App\Models\Collection;
use Livewire\Component;

/**
 * Outils : bascule une collection en "v2 beta" (table collections, colonne is_in_v2beta), pour
 * basculer progressivement les collections de la v1 vers la nouvelle version du site.
 * Réservé aux administrateurs (admin et sysadmin) : pas de retour en arrière depuis cet outil.
 */
class CollectionV2Beta extends Component
{
    protected static $middlewares = [
        'auth.bdfiadmin',
        'admin.maintenance',
    ];

    public string $search = '';

    /** @var array<int, array{id: int, label: string, year_start: ?int, is_in_v2beta: bool}> */
    public array $results = [];

    public string $message = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);
    }

    public function updatedSearch(): void
    {
        $this->message = '';

        $term = trim($this->search);
        if ($term === '') {
            $this->results = [];

            return;
        }

        $this->results = $this->search($term);
    }

    /** @return array<int, array{id: int, label: string, year_start: ?int, is_in_v2beta: bool}> */
    private function search(string $term): array
    {
        return Collection::query()
            ->where(function ($q) use ($term) {
                if (ctype_digit($term)) {
                    $q->orWhere('id', (int) $term);
                }
                $q->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('alt_names', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%");
            })
            ->with(['publisher:id,name', 'publisher2:id,name', 'publisher3:id,name'])
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn (Collection $c) => [
                'id' => $c->id,
                'label' => $c->full_short_name,
                'year_start' => $c->year_start ?: null,
                'is_in_v2beta' => (bool) $c->is_in_v2beta,
            ])
            ->all();
    }

    public function activate(int $id): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);

        $collection = Collection::find($id);

        if (!$collection || $collection->is_in_v2beta) {
            return;
        }

        $collection->is_in_v2beta = true;
        $collection->save();

        $this->message = "« {$collection->name} » insérée en V2 beta.";

        // Rafraîchit les résultats affichés (le badge doit changer sans re-saisir la recherche)
        $this->results = $this->search(trim($this->search));
    }

    public function render()
    {
        return view('livewire.collection-v2-beta');
    }
}
