<?php

namespace App\Livewire;

use App\Enums\PopulateScope;
use App\Enums\PopulateStatus;
use App\Enums\UserRole;
use App\Models\Collection as BookCollection;
use App\Models\PopulateComment;
use App\Models\PopulateItem;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Suivi des données V2 (/admin/suivi-enrichissement-base-v2) : liste filtrable à gauche, ligne choisie à droite.
 *
 * Droits :
 *  - contributeur et plus : consulter, exporter, commenter, modifier ses commentaires, choisir la personne en
 *    action en commentant ;
 *  - membre et plus : ajouter une ligne ;
 *  - administrateur : changer les états et les autres champs, régler ou rouvrir un commentaire, retirer une ligne.
 */
class PopulateTracking extends Component
{
    protected static $middlewares = [
        'auth.bdfiadmin',
        'admin.maintenance',
    ];

    /** Valeurs du filtre Statut en plus des états : liste par défaut, tout, non renseigné, à mettre à jour */
    public const CURRENT = 'courant';

    /** Utilisateurs d'ID 1 à 9 : réservés aux comptes "non humains" (bdfi, robot...), jamais en action */
    private const LAST_RESERVED_USER_ID = 9;
    public const ALL = 'tous';
    public const EMPTY = 'vide';
    public const TO_UPDATE = 'a_mettre_a_jour';

    #[Url(as: 'nom', except: '')]
    public string $search = '';

    /** '', 'oui', 'non' ou 'vide' */
    #[Url(as: 'active', except: '')]
    public string $active = '';

    #[Url(as: 'statut', except: self::CURRENT)]
    public string $status = self::CURRENT;

    /** '', 'tous' (quelqu'un en action), 'personne' ou un id d'utilisateur */
    #[Url(as: 'action', except: '')]
    public string $assigned = '';

    /** Ligne affichée : adresse directe de chaque sujet */
    #[Url(as: 'ligne', history: true)]
    public ?int $itemId = null;

    // Nouveau commentaire, et personne à mettre en action en même temps ('' : ne pas changer, 'personne' : aucune)
    public string $newComment = '';
    public string $newAssigned = '';

    // Commentaire en cours de modification
    public ?int $editingId = null;
    public string $editingText = '';

    // Ajout d'une ligne (panneau ouvert ou non, recherche)
    public bool $adding = false;
    public string $addSearch = '';

    /** Confirmation affichée après un enregistrement */
    public string $message = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasProponentRole(), 403);
    }

    /** La liste par défaut est réduite : dès qu'on cherche autre chose, on cherche dans toutes les lignes */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'active', 'assigned']) && $this->status === self::CURRENT && $this->{$property} !== '') {
            $this->status = self::ALL;
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'active', 'status', 'assigned');
    }

    public function show(int $id): void
    {
        $this->itemId = $id;
        $this->clearForms();
    }

    public function close(): void
    {
        $this->itemId = null;
        $this->clearForms();
    }

    /** Changement de ligne par les boutons Précédent et Suivant du navigateur */
    public function updatedItemId(): void
    {
        $this->clearForms();
    }

    private function clearForms(): void
    {
        $this->reset('newComment', 'newAssigned', 'editingId', 'editingText', 'message');
        $this->resetErrorBag();
    }

    /**
     * Enregistre un champ dès qu'il est changé. Seul ce champ est écrit : deux administrateurs peuvent travailler
     * sur la même ligne sans effacer le travail de l'autre.
     */
    public function setField(string $field, ?string $value): void
    {
        abort_unless(auth()->user()->hasAdminRole(), 403);

        $item = PopulateItem::findOrFail($this->itemId);
        $value = trim((string) $value);
        $this->message = '';
        $this->resetErrorBag();

        if (in_array($field, ['global_status', 'v1_status', ...array_keys(PopulateItem::STATUSES)], true)) {
            $new = $value === '' ? null : PopulateStatus::tryFrom($value);
            $valid = $value === '' || $new !== null;
        } elseif (in_array($field, ['global_year', 'v1_year'], true)) {
            $new = $value === '' ? null : (int) $value;
            $valid = $value === '' || preg_match('/^(19|20)\d\d$/', $value);
        } elseif ($field === 'is_active') {
            $new = $value === '' ? null : $value === '1';
            $valid = in_array($value, ['', '0', '1'], true);
        } elseif ($field === 'assigned_user_id') {
            $new = $value === '' ? null : (int) $value;
            $valid = $value === '' || $this->assignable()->has($new);
        } elseif ($field === 'publisher_scope') {
            $new = PopulateScope::tryFrom($value);
            $valid = $new !== null && $item->publisher_id !== null;
        } elseif (in_array($field, ['excel_files', 'v1_files'], true)) {
            $new = $value === '' ? null : $value;
            $valid = mb_strlen($value) <= 5000;
        } else {
            abort(404);
        }

        if (! $valid) {
            $this->addError($field, str_ends_with($field, '_year') ? 'Une année sur quatre chiffres, ou rien.' : 'Valeur refusée.');

            return;
        }

        $item->update([$field => $new]);
        $this->message = 'Enregistré.';
    }

    public function addComment(): void
    {
        $this->message = '';
        $this->newComment = trim($this->newComment);
        $this->validate(
            ['newComment' => 'required|string|max:5000'],
            ['newComment.required' => 'Le commentaire est vide.', 'newComment.max' => 'Le commentaire dépasse 5000 caractères.'],
        );
        if ($this->newAssigned !== '' && $this->newAssigned !== 'personne' && ! $this->assignable()->has((int) $this->newAssigned)) {
            $this->addError('newAssigned', 'Cette personne n\'a pas accès au suivi.');

            return;
        }

        $item = PopulateItem::findOrFail($this->itemId);
        $item->comments()->create(['user_id' => auth()->id(), 'content' => $this->newComment]);
        if ($this->newAssigned !== '') {
            $item->update(['assigned_user_id' => $this->newAssigned === 'personne' ? null : (int) $this->newAssigned]);
        }

        $this->reset('newComment', 'newAssigned');
        $this->message = 'Commentaire ajouté.';
    }

    /** Commentaire de la ligne affichée, et d'elle seule */
    private function comment(int $id): PopulateComment
    {
        return PopulateComment::where('populate_item_id', $this->itemId)->findOrFail($id);
    }

    public function editComment(int $id): void
    {
        $comment = $this->comment($id);
        abort_unless($comment->isEditableBy(auth()->user()), 403);

        $this->editingId = $id;
        $this->editingText = $comment->content;
        $this->message = '';
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editingText');
        $this->resetErrorBag();
    }

    public function saveComment(): void
    {
        $comment = $this->comment((int) $this->editingId);
        abort_unless($comment->isEditableBy(auth()->user()), 403);

        $this->editingText = trim($this->editingText);
        $this->validate(
            ['editingText' => 'required|string|max:5000'],
            ['editingText.required' => 'Le commentaire est vide.', 'editingText.max' => 'Le commentaire dépasse 5000 caractères.'],
        );

        $comment->update(['content' => $this->editingText]);
        $this->cancelEdit();
        $this->message = 'Commentaire modifié.';
    }

    /** Règle un commentaire, ou le rouvre */
    public function toggleSettled(int $id): void
    {
        abort_unless(auth()->user()->hasAdminRole(), 403);

        $comment = $this->comment($id);
        $comment->timestamps = false;   // la date de modification est celle du texte
        $comment->update(['is_settled' => ! $comment->is_settled]);
        $this->message = $comment->is_settled ? 'Commentaire réglé.' : 'Commentaire rouvert.';
    }

    /** Ajoute la ligne d'une collection ou, avec $scope, d'un éditeur ; si elle existe déjà, l'ouvre */
    public function addItem(int $id, ?string $scope = null): void
    {
        abort_unless(auth()->user()->hasMemberRole(), 403);

        if ($scope === null) {
            $link = ['collection_id' => BookCollection::findOrFail($id)->id];
            $values = [];
        } else {
            $link = ['publisher_id' => Publisher::findOrFail($id)->id];
            $values = ['publisher_scope' => PopulateScope::from($scope)];
        }

        $item = PopulateItem::firstOrCreate($link, $values + ['global_status' => PopulateStatus::A_FAIRE]);
        $this->show($item->id);
        $this->message = $item->wasRecentlyCreated ? 'Ligne ajoutée, à faire.' : 'Cette ligne existait déjà.';
        if ($this->addSearch !== '') {
            $this->reset('adding', 'addSearch');
        }
    }

    public function deleteItem(): void
    {
        abort_unless(auth()->user()->hasAdminRole(), 403);

        $item = PopulateItem::findOrFail($this->itemId);
        $item->comments()->delete();
        $item->delete();
        $this->close();
        $this->message = 'Ligne retirée du suivi.';
    }

    /** @return Collection<int, string> Personnes ayant accès au suivi, hors comptes réservés : id => nom */
    private function assignable(): Collection
    {
        return User::where('role', '!=', UserRole::USER)->where('id', '>', self::LAST_RESERVED_USER_ID)->orderBy('name')->pluck('name', 'id');
    }

    /** Collections de la V2 bêta sans ligne de suivi, ni couvertes par la ligne d'un ensemble ou d'un éditeur */
    private function forgottenCollections(): Collection
    {
        $tracked = PopulateItem::whereNotNull('collection_id')->pluck('collection_id');
        $publishers = PopulateItem::where('publisher_scope', PopulateScope::ALL)->pluck('publisher_id');

        return BookCollection::with('publisher:id,name')->where('is_in_v2beta', true)
            ->whereNotIn('id', $tracked)
            ->where(fn ($q) => $q->whereNull('parent_id')->orWhereNotIn('parent_id', $tracked))
            ->where(fn ($q) => $q->whereNull('publisher_id')->orWhereNotIn('publisher_id', $publishers))
            ->get()
            ->sortBy(fn ($c) => Str::slug($c->publisher?->name) . ' ' . Str::slug($c->name))
            ->values();
    }

    /** @return array{collections: Collection, publishers: Collection} Fiches trouvées pour ajouter une ligne */
    private function addResults(): array
    {
        $words = array_filter(explode(' ', trim($this->addSearch)));
        if (mb_strlen(trim($this->addSearch)) < 2) {
            return ['collections' => collect(), 'publishers' => collect()];
        }

        $collections = BookCollection::with(['publisher:id,name', 'publisher2:id,name', 'publisher3:id,name']);
        $publishers = Publisher::query();
        foreach ($words as $word) {
            $collections->where(fn ($q) => $q->where('name', 'like', "%$word%")
                ->orWhereHas('publisher', fn ($p) => $p->where('name', 'like', "%$word%")));
            $publishers->where('name', 'like', "%$word%");
        }

        return [
            'collections' => $collections->orderBy('name')->limit(30)->get(),
            'publishers' => $publishers->orderBy('name')->limit(10)->get(['id', 'name']),
        ];
    }

    /** @return Collection<int, PopulateItem> Lignes filtrées, par éditeur puis collection */
    private function items(): Collection
    {
        $query = PopulateItem::query()
            ->with(['collection.publisher:id,name,slug', 'publisher:id,name,slug', 'assignedUser:id,name'])
            ->withCount('openComments');

        match ($this->active) {
            'oui'   => $query->where('is_active', true),
            'non'   => $query->where('is_active', false),
            'vide'  => $query->whereNull('is_active'),
            default => null,
        };

        if ($this->assigned === 'personne') {
            $query->whereNull('assigned_user_id');
        } elseif ($this->assigned === 'tous') {
            $query->whereNotNull('assigned_user_id');
        } elseif (ctype_digit($this->assigned)) {
            $query->where('assigned_user_id', (int) $this->assigned);
        }

        if ($this->status === self::CURRENT) {
            $query->where(fn ($q) => $q->where('global_status', PopulateStatus::EN_COURS)->orWhere('assigned_user_id', auth()->id()));
        } elseif ($this->status === self::EMPTY) {
            $query->whereNull('global_status');
        } elseif ($status = PopulateStatus::tryFrom($this->status)) {
            $query->where('global_status', $status);
        }

        // Recherche et tri sans tenir compte des accents ni de la casse
        $words = array_filter(explode(' ', Str::lower(Str::ascii(trim($this->search)))));

        return $query->get()
            ->when($this->status === self::TO_UPDATE, fn ($items) => $items->filter->needsUpdate())
            ->filter(fn (PopulateItem $item) => $words === [] || Str::containsAll(Str::lower(Str::ascii($item->fullName())), $words))
            ->sortBy(fn (PopulateItem $item) => Str::slug($item->publisherName()) . ' ' . Str::slug($item->subjectName()))
            ->values();
    }

    /** Export de la liste affichée, lisible par Excel (UTF-8 avec BOM, points-virgules) */
    public function export()
    {
        $items = $this->items()->load('comments.user:id,name');

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Éditeur', 'Collection', 'Active', 'Statut global', 'Jusqu\'à', 'En action', ...array_values(PopulateItem::STATUSES),
                'Fichiers Excel', 'Fichiers V1', 'Statut V1', 'Commentaires ouverts', 'Commentaires réglés',
            ], ';');

            foreach ($items as $item) {
                $comments = fn (bool $settled) => $item->comments->where('is_settled', $settled)
                    ->map(fn ($c) => $c->authorName() . ' : ' . $c->content)->implode("\n");
                fputcsv($out, array_map($this->csvCell(...), [
                    $item->publisherName(),
                    $item->subjectName(),
                    $item->is_active === null ? '' : ($item->is_active ? 'oui' : 'non'),
                    $item->global_status?->getLabel(),
                    $item->global_year,
                    $item->assignedName(),
                    ...array_map(fn ($field) => $item->{$field}?->getLabel(), array_keys(PopulateItem::STATUSES)),
                    $item->excel_files,
                    $item->v1_files,
                    $item->v1Label(),
                    $comments(false),
                    $comments(true),
                ]), ';');
            }
            fclose($out);
        }, 'suivi-donnees-v2-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Un texte qui commence par =, +, - ou @ serait pris pour une formule par Excel */
    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    public function render()
    {
        $item = $this->itemId
            ? PopulateItem::with(['collection.publisher', 'collection.subcollections:id,parent_id,name', 'publisher', 'assignedUser:id,name', 'comments.user:id,name'])->find($this->itemId)
            : null;

        $user = auth()->user();
        $adding = $this->adding && $user->hasMemberRole();

        return view('livewire.populate-tracking', [
            'canAdd' => $user->hasMemberRole(),
            'canEdit' => $user->hasAdminRole(),
            'assignable' => $item ? $this->assignable() : collect(),
            'found' => $adding ? $this->addResults() : null,
            'forgotten' => $adding ? $this->forgottenCollections() : null,
            'items' => $this->items(),
            'total' => PopulateItem::count(),
            'item' => $item,
            'counts' => $item ? [
                'total' => $item->publicationsQuery()->count(),
                'verified' => $item->publicationsQuery()->where('is_verified', true)->count(),
            ] : null,
            'people' => User::whereIn('id', PopulateItem::whereNotNull('assigned_user_id')->select('assigned_user_id'))
                ->orWhere('id', auth()->id())->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
