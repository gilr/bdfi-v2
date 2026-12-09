<?php

namespace App\Livewire;

use App\Models\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Outils : réordonne les publications d'une collection (colonne "order" de la table de liaison
 * collection_publication), en remplacement de l'ancienne commande console bdfi:re-order-collections.
 * "order" n'a qu'un rôle de tri d'affichage ; "number" (la numérotation éventuelle de la collection,
 * saisie à part) n'est jamais modifié ici, mais prime sur le calcul quand il est renseigné :
 *
 * - Ouvrages numérotés : ordonnés selon leur numéro (tri "naturel", ex. 2 avant 10).
 * - Ouvrages non numérotés : ordonnés par date de parution, puis ISBN (hors clef finale), puis titre ;
 *   chacun est inséré à la position la plus tardive possible qui reste avant tout ouvrage numéroté
 *   de date postérieure à la sienne (cf. CollectionReorder::merge()).
 */
class CollectionReorder extends Component
{
    protected static $middlewares = [
        'auth.bdfiadmin',
        'admin.maintenance',
    ];

    public string $search = '';

    /** @var array<int, array{id: int, label: string}> */
    public array $results = [];

    public ?int $collectionId = null;
    public ?string $collectionLabel = null;

    /** @var array<int, array{pivot_id: int, name: string, date: ?string, number: ?string, isbn: ?string, old_order: int, new_order: int, changed: bool}>|null */
    public ?array $preview = null;

    public bool $applied = false;
    public string $error = '';

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);

        if (is_numeric(request()->query('collection'))) {
            $this->select((int) request()->query('collection'));
        }
    }

    public function updatedSearch(): void
    {
        $this->reset('collectionId', 'collectionLabel', 'preview', 'applied', 'error');

        $term = trim($this->search);
        if (mb_strlen($term) < 2) {
            $this->results = [];

            return;
        }

        $this->results = Collection::where('name', 'like', "%{$term}%")
            ->orWhere('alt_names', 'like', "%{$term}%")
            ->with(['publisher:id,name', 'publisher2:id,name', 'publisher3:id,name'])
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn (Collection $c) => ['id' => $c->id, 'label' => $c->full_short_name])
            ->all();
    }

    public function select(int $id): void
    {
        $collection = Collection::with(['publisher:id,name', 'publisher2:id,name', 'publisher3:id,name'])->find($id);

        if (!$collection) {
            return;
        }

        $this->collectionId = $collection->id;
        $this->collectionLabel = $collection->full_short_name;
        $this->results = [];
        $this->preview = null;
        $this->applied = false;
        $this->error = '';
    }

    public function clear(): void
    {
        $this->reset('search', 'results', 'collectionId', 'collectionLabel', 'preview', 'applied', 'error');
    }

    /** Calcule le nouvel ordre, sans rien écrire en base */
    public function compute(): void
    {
        $this->applied = false;
        $this->error = '';

        $collection = $this->collectionId ? Collection::find($this->collectionId) : null;

        if (!$collection) {
            $this->error = 'Veuillez sélectionner une collection.';
            $this->preview = null;

            return;
        }

        $rows = $collection->allPublications()
            ->get(['publications.id', 'publications.name', 'publications.approximate_parution', 'publications.isbn'])
            ->map(fn ($p) => [
                'pivot_id' => $p->pivot->id,
                'name' => $p->name,
                'date' => $p->approximate_parution,
                'number' => $p->pivot->number,
                'isbn' => $p->isbn,
                'old_order' => (int) $p->pivot->order,
            ]);

        if ($rows->count() < 2) {
            $this->error = 'Cette collection a moins de deux publications : rien à réordonner.';
            $this->preview = null;

            return;
        }

        $sorted = self::merge($rows);

        $this->preview = $sorted->map(fn ($row, $i) => [
            ...$row,
            'new_order' => $i + 1,
            'changed' => ($i + 1) !== $row['old_order'],
        ])->all();
    }

    /** Date vide (parution non encore connue, ex. ouvrage annoncé) : classée après toutes les dates connues */
    private static function sortableDate(?string $date): string
    {
        return $date === null || $date === '' ? '9999-99-99' : $date;
    }

    /** ISBN sans sa clef finale (dernier caractère significatif), pour comparer des ISBN d'une même collection */
    private static function isbnCore(?string $isbn): string
    {
        $digits = preg_replace('/[^0-9Xx]/', '', (string) $isbn);

        return $digits === '' ? '' : substr($digits, 0, -1);
    }

    /**
     * Fusionne les ouvrages numérotés (ordonnés par leur numéro) et non numérotés (ordonnés par date,
     * puis ISBN hors clef finale, puis titre), chaque non-numéroté étant inséré à la position la plus
     * tardive possible qui reste avant tout numéroté de date postérieure à la sienne.
     *
     * @param SupportCollection<int, array{date: ?string, number: ?string, isbn: ?string, name: string}> $rows
     * @return SupportCollection<int, array>
     */
    private static function merge(SupportCollection $rows): SupportCollection
    {
        $numbered = $rows->filter(fn ($r) => trim((string) $r['number']) !== '')
            ->sort(fn ($a, $b) => strnatcmp((string) $a['number'], (string) $b['number']))
            ->values();

        $unnumbered = $rows->filter(fn ($r) => trim((string) $r['number']) === '')
            ->sort(fn ($a, $b) => [self::sortableDate($a['date']), self::isbnCore($a['isbn']), $a['name']]
                <=> [self::sortableDate($b['date']), self::isbnCore($b['isbn']), $b['name']])
            ->values();

        // Date (avec sentinelle) de chaque numéroté, calculée une seule fois
        $numberedDates = $numbered->map(fn ($n) => self::sortableDate($n['date']));

        // Regroupe les non-numérotés par position d'insertion (juste avant le premier numéroté de date postérieure)
        $byInsertIndex = [];
        foreach ($unnumbered as $row) {
            $date = self::sortableDate($row['date']);
            $insertIndex = $numberedDates->count();
            foreach ($numberedDates as $i => $numberedDate) {
                if ($numberedDate > $date) {
                    $insertIndex = $i;
                    break;
                }
            }
            $byInsertIndex[$insertIndex][] = $row;
        }

        $result = collect();
        for ($i = 0; $i <= $numbered->count(); $i++) {
            foreach ($byInsertIndex[$i] ?? [] as $row) {
                $result->push($row);
            }
            if ($i < $numbered->count()) {
                $result->push($numbered[$i]);
            }
        }

        return $result;
    }

    /** Écrit le nouvel ordre calculé par compute() */
    public function apply(): void
    {
        abort_unless(auth()->user()?->hasProponentRole(), 403);

        if ($this->preview === null) {
            $this->error = 'Calculez d\'abord le nouvel ordre.';

            return;
        }

        DB::transaction(function () {
            foreach ($this->preview as $row) {
                if ($row['changed']) {
                    DB::table('collection_publication')->where('id', $row['pivot_id'])->update(['order' => $row['new_order']]);
                }
            }
        });

        $this->applied = true;
    }

    public function render()
    {
        return view('livewire.collection-reorder');
    }
}
