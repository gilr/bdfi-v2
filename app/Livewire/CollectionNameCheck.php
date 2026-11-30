<?php

namespace App\Livewire;

use App\Models\Collection;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Nom d'une collection à créer, avec contrôle des doublons EN FONCTION DE L'ÉDITEUR choisi juste avant dans le
 * formulaire (EntityPicker "publisher", qui prévient par l'évènement "entity-changed") :
 *  - toutes les collections de nom similaire chez cet éditeur (ou sans éditeur si aucun n'est choisi) sont listées ;
 *  - seul un nom IDENTIQUE chez le même éditeur (ou sans éditeur) demande de confirmer la création (case "homonyme") ;
 *  - un éditeur à créer (nom saisi, non sélectionné) n'a encore aucune collection : rien à comparer.
 * Rend le champ "name" et la case "homonym" dans le <form> classique englobant.
 */
class CollectionNameCheck extends Component
{
    public string $value = '';
    public ?int $publisherId = null;
    public string $publisherName = '';
    public bool $homonym = false;

    /** @var array<int, array{id: int, name: string, slug: ?string, year: string, exact: bool}> */
    public array $similar = [];
    public bool $exact = false;

    public function mount(mixed $oldValue = null, mixed $oldPublisherId = null, mixed $oldPublisherName = null, mixed $oldHomonym = null): void
    {
        $this->value = (string) $oldValue;
        $this->publisherId = filled($oldPublisherId) && ctype_digit((string) $oldPublisherId) ? (int) $oldPublisherId : null;
        $this->publisherName = $this->publisherId === null ? trim((string) $oldPublisherName) : '';
        $this->homonym = filter_var($oldHomonym, FILTER_VALIDATE_BOOLEAN);
        $this->check();
    }

    /** L'éditeur a changé dans le formulaire : id sélectionné, ou nom saisi (éditeur à créer), ou rien (sans éditeur) */
    #[On('entity-changed')]
    public function publisherChanged(string $field, $id = null, string $name = ''): void
    {
        if ($field !== 'publisher') {
            return;
        }

        $this->publisherId = $id !== null ? (int) $id : null;
        $this->publisherName = $this->publisherId === null ? trim($name) : '';
        $this->homonym = false;
        $this->check();
    }

    public function updatedValue(): void
    {
        $this->homonym = false;
        $this->check();
    }

    /** Collections de même éditeur (l'un des trois éditeurs possibles), ou sans éditeur si aucun n'est choisi */
    private static function atPublisher(Builder $query, ?int $publisherId): Builder
    {
        return $publisherId !== null
            ? $query->where(fn ($q) => $q->where('publisher_id', $publisherId)->orWhere('publisher2_id', $publisherId)->orWhere('publisher3_id', $publisherId))
            : $query->whereNull('publisher_id')->whereNull('publisher2_id')->whereNull('publisher3_id');
    }

    /**
     * Collections de MÊME NOM chez cet éditeur (ou sans éditeur) : création à confirmer. Aucune pour un éditeur à créer.
     * Utilisé aussi côté serveur à l'enregistrement.
     */
    public static function exactMatches(string $name, ?int $publisherId): Builder
    {
        return self::atPublisher(Collection::where('name', trim($name)), $publisherId);
    }

    private function check(): void
    {
        $name = trim($this->value);
        $this->similar = [];
        $this->exact = false;

        // Éditeur à créer : aucune collection possible chez lui
        if (mb_strlen($name) < 2 || ($this->publisherId === null && $this->publisherName !== '')) {
            return;
        }

        $this->similar = self::atPublisher(
                Collection::where(fn ($q) => $q->where('name', 'like', "%{$name}%")->orWhere('shortname', 'like', "%{$name}%")),
                $this->publisherId
            )
            ->orderBy('name')->limit(15)->get(['id', 'name', 'slug', 'year_start'])
            ->map(fn ($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'slug'  => $c->slug,
                'year'  => (string) $c->year_start,
                'exact' => mb_strtolower(trim($c->name)) === mb_strtolower($name),
            ])->all();

        $this->exact = self::exactMatches($name, $this->publisherId)->exists();
    }

    public function render()
    {
        return view('livewire.collection-name-check');
    }
}
