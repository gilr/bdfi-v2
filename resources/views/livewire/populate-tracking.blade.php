<div class="populate">
    {{-- Mise en page propre à cette page : liste (un tiers) et ligne choisie (deux tiers) ; sur téléphone, l'une puis l'autre --}}
    <style>
        .populate-text { white-space: pre-line; overflow-wrap: anywhere; }
        /* Champs resserrés en hauteur, pour laisser voir les commentaires */
        .populate-fields { gap: .25rem .5rem; }
        .populate-field { padding: .125rem .5rem .25rem; }
        .populate-field .populate-label { display: block; font-size: .75rem; line-height: 1rem; }
        .populate-field .populate-input { padding-top: .125rem; padding-bottom: .125rem; line-height: 1.25rem; }
        textarea.populate-input:not(:focus) { white-space: pre; overflow: hidden; resize: none; }
        .populate-value { padding: 0 .375rem; border-radius: .25rem; }
        @media (min-width: 768px) {
            .populate-columns { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); gap: 1.5rem; align-items: start; }
            .populate-list { max-height: 70vh; overflow-y: auto; }
            .populate-back { display: none; }
        }
        @media (max-width: 767px) {
            .populate-has-item .populate-left, .populate-no-item .populate-right { display: none; }
        }
    </style>

    @if (env('APP_TEST') == "true")
        <div class="border border-red-800 bg-red-100 rounded-lg p-2 mb-4">
            <b>Page de démonstration</b> : le vrai suivi est sur le site de production. Rien de ce qui est affiché ici n'est à jour.<br>
            Vous pouvez néanmoins modifier afin de tester le principe et proposer des améliorations.
            @if ($canEdit)
                <br>Les changements d'états et des autres champs sont enregistrés à la volée, sans validation.
            @endif
        </div>
    @elseif ($canEdit)
        <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2 mb-4 text-sm">
            <span class="font-semibold">Attention !</span> Les changements d'états et des autres champs sont enregistrés à la volée, sans validation.
        </div>
    @endif

    <div class="populate-columns {{ $itemId ? 'populate-has-item' : 'populate-no-item' }}">

        {{-- Filtres et liste --}}
        <div class="populate-left">
            <div class="grid grid-cols-2 gap-2 text-sm">
                <input type="text" wire:model.live.debounce.400ms="search" placeholder="Éditeur ou collection…" autocomplete="off" aria-label="Éditeur ou collection"
                       class="border border-gray-400 rounded py-1 text-sm w-full">
                <select wire:model.live="status" aria-label="Statut" class="border border-gray-400 rounded py-1 pr-8 text-sm w-full">
                    <option value="{{ App\Livewire\PopulateTracking::CURRENT }}">En cours, et mes actions</option>
                    <option value="{{ App\Livewire\PopulateTracking::ALL }}">Tous les statuts</option>
                    <option value="{{ App\Livewire\PopulateTracking::TO_UPDATE }}">À mettre à jour</option>
                    @foreach (App\Enums\PopulateStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->getLabel() }}</option>
                    @endforeach
                    <option value="{{ App\Livewire\PopulateTracking::EMPTY }}">Non renseigné</option>
                </select>
                <select wire:model.live="active" aria-label="Active" class="border border-gray-400 rounded py-1 pr-8 text-sm w-full">
                    <option value="">Actives ou non</option>
                    <option value="oui">Actives</option>
                    <option value="non">Non actives</option>
                    <option value="vide">Non renseigné</option>
                </select>
                <select wire:model.live="assigned" aria-label="Personne en action" class="border border-gray-400 rounded py-1 pr-8 text-sm w-full">
                    <option value="">Action : --</option>
                    <option value="tous">Action : tous</option>
                    <option value="personne">Action : personne</option>
                    @foreach ($people as $id => $name)
                        <option value="{{ $id }}">Action : {{ $name }}{{ $id === auth()->id() ? ' (moi)' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex justify-between py-2 text-sm text-gray-600">
                <span>{{ $items->count() }} sur {{ $total }} · <button type="button" wire:click="resetFilters" class="text-yellow-800 border-b border-yellow-600">Effacer les filtres</button></span>
                <button type="button" wire:click="export" class="text-yellow-800 border-b border-yellow-600" title="Exporter la liste affichée, commentaires compris">Export CSV</button>
            </div>

            @if ($canAdd)
                <div class="pb-2 text-sm">
                    <button type="button" wire:click="$toggle('adding')" class="text-yellow-800 border-b border-yellow-600">{{ $adding ? 'Fermer l\'ajout' : 'Ajouter une ligne' }}</button>
                </div>
            @endif
            @if ($found !== null)
                <div class="border border-blue-800 bg-blue-50 rounded p-2 mb-4 text-sm">
                    <input type="text" wire:model.live.debounce.400ms="addSearch" placeholder="Collection ou éditeur de la base…" autocomplete="off" aria-label="Collection ou éditeur à ajouter"
                           class="border border-gray-400 rounded py-1 text-sm w-full">
                    <div style="max-height: 40vh; overflow-y: auto">
                        @foreach ($found['publishers'] as $p)
                            <div wire:key="add-p{{ $p->id }}" class="py-1 border-b border-blue-200">
                                Éditeur <b>{{ $p->name }}</b> :
                                @foreach (App\Enums\PopulateScope::cases() as $scope)
                                    <button type="button" wire:click="addItem({{ $p->id }}, '{{ $scope->value }}')" class="text-yellow-800 border-b border-yellow-600">{{ $scope->getLabel() }}</button>{{ $loop->last ? '' : ' ·' }}
                                @endforeach
                            </div>
                        @endforeach
                        @foreach ($found['collections'] as $c)
                            <div wire:key="add-c{{ $c->id }}" class="py-1 border-b border-blue-200">
                                <button type="button" wire:click="addItem({{ $c->id }})" class="text-yellow-800 border-b border-yellow-600 text-left">{{ $c->fullName }}</button>
                            </div>
                        @endforeach
                        @if (mb_strlen(trim($addSearch)) >= 2)
                            @if ($found['publishers']->isEmpty() && $found['collections']->isEmpty())
                                <p class="pt-2 italic">Aucune fiche trouvée.</p>
                            @elseif ($found['collections']->count() === 30)
                                <p class="pt-2 italic">Seules les 30 premières collections sont affichées : précise la recherche.</p>
                            @endif
                        @else
                            <p class="pt-2 font-semibold">Collections oubliées ({{ $forgotten->count() }})</p>
                            <p class="text-xs text-gray-600">Présentes en V2 bêta, mais sans ligne de suivi.</p>
                            @foreach ($forgotten as $c)
                                <div wire:key="forgotten-{{ $c->id }}" class="flex justify-between gap-2 py-1 border-b border-blue-200">
                                    <span class="min-w-0">{{ $c->fullName }}</span>
                                    <button type="button" wire:click="addItem({{ $c->id }})" class="text-yellow-800 border-b border-yellow-600">Ajouter</button>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endif

            <div class="populate-list border border-blue-800">
                @forelse ($items as $row)
                    <button type="button" wire:key="item-{{ $row->id }}" wire:click="show({{ $row->id }})" @if ($item?->id === $row->id) aria-current="true" @endif
                            class="block w-full text-left p-2 text-sm border-b border-blue-200 {{ $item?->id === $row->id ? 'bg-yellow-100' : 'hover:bg-yellow-100' }}">
                        <span class="flex justify-between gap-2">
                            <span class="min-w-0">
                                <span class="text-gray-600">{{ $row->publisherName() }}</span><br>
                                <span class="font-semibold">{{ $row->subjectName() }}</span>
                                @if ($row->open_comments_count)
                                    <span class="text-xs text-gray-500" title="Commentaires ouverts">({{ $row->open_comments_count }})</span>
                                @endif
                            </span>
                            <span class="text-right text-xs whitespace-nowrap">
                                {{ $row->globalLabel() ?? '–' }}
                                @if ($row->needsUpdate())
                                    <br><span class="text-red-700">à mettre à jour</span>
                                @endif
                                @if ($row->assignedName())
                                    <br><span class="text-gray-600">{{ $row->assignedName() }}</span>
                                @endif
                            </span>
                        </span>
                    </button>
                @empty
                    <p class="p-2 text-sm italic">Aucune ligne.</p>
                @endforelse
            </div>
        </div>

        {{-- Ligne choisie --}}
        <div class="populate-right" wire:loading.class="opacity-50" wire:target="show">
            <div class="text-sm text-green-800" role="status" style="min-height: 1.25rem">{{ $message }}</div>
            @if ($item)
                <button type="button" wire:click="close" class="populate-back mb-2 text-sm text-yellow-800 border-b border-yellow-600">&larr; Retour à la liste</button>

                <div class="text-gray-600">{{ $item->publisherName() }}</div>
                <h3 class="text-xl font-semibold">{{ $item->subjectName() }}</h3>
                @if ($canEdit && $item->publisher_id)
                    <select wire:key="scope-{{ $item->id }}" wire:change="setField('publisher_scope', $event.target.value)" aria-label="Ouvrages couverts" class="border border-gray-400 rounded py-1 pr-8 text-sm">
                        @foreach (App\Enums\PopulateScope::cases() as $scope)
                            <option value="{{ $scope->value }}" @selected($item->publisher_scope === $scope)>{{ $scope->getLabel() }}</option>
                        @endforeach
                    </select>
                @endif
                @if ($item->collection?->subcollections->isNotEmpty())
                    <div class="text-sm text-gray-600">Ensemble, avec : {{ $item->collection->subcollections->pluck('name')->implode(', ') }}</div>
                @endif

                <div class="py-2 text-sm">
                    @if ($item->pageUrl())
                        <x-admin.link-ext :lien="$item->pageUrl()">Page</x-admin.link-ext> ·
                    @endif
                    @if (auth()->user()->canOpenAdminLink($item->filamentUrl()))
                        <x-admin.link-ext :lien="$item->filamentUrl()">Fiche Filament</x-admin.link-ext> ·
                    @endif
                    @if ($item->collection?->forum_topic_id)
                        <x-admin.link-ext lien="https://forums.bdfi.net/viewtopic.php?id={{ $item->collection->forum_topic_id }}">Forum</x-admin.link-ext> ·
                    @endif
                    <span x-data="{ copied: false }" wire:key="copy-{{ $item->id }}">
                        <button type="button" class="text-yellow-800 border-b border-yellow-600" data-url="{{ url('/admin/suivi-enrichissement-base-v2?ligne=' . $item->id) }}"
                                x-on:click="const url = $el.dataset.url; if (navigator.clipboard) { navigator.clipboard.writeText(url).then(() => copied = true) } else { window.prompt('Lien à copier :', url) }">Copier le lien</button>
                        <span x-show="copied" style="display: none" class="text-green-800">copié</span>
                    </span>
                </div>

                @php
                    $states = collect(App\Enums\PopulateStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])->all();
                    // Personne en action sans compte sur ce site (copie de la production), ou qui n'a plus accès
                    $people = $assignable->all() + ($item->assigned_user_id ? [$item->assigned_user_id => $item->assignedName()] : []);
                    $box = 'populate-field border border-gray-200 rounded';
                    $mainBox = 'populate-field border border-blue-800 bg-blue-50 rounded';
                    $colors = collect(App\Enums\PopulateStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->background()])->all();
                    $activeColors = ['1' => App\Enums\PopulateStatus::A_FAIRE->background(), '0' => App\Enums\PopulateStatus::NA->background()];
                @endphp

                <div class="grid grid-cols-2 xl:grid-cols-4 populate-fields">
                    <x-admin.populate-field :class="$mainBox" :item="$item" name="is_active" label="Active" :options="['1' => 'Oui', '0' => 'Non']" :colors="$activeColors" :edit="$canEdit" />
                    <x-admin.populate-field :class="$mainBox" :item="$item" name="global_status" label="Statut global" :options="$states" :colors="$colors" :edit="$canEdit" />
                    <x-admin.populate-field :class="$mainBox" :item="$item" name="global_year" label="Jusqu'à" type="year" :edit="$canEdit" />
                    <x-admin.populate-field :class="$mainBox" :item="$item" name="assigned_user_id" label="En action" :options="$people" :edit="$canEdit" />
                </div>
                @if ($item->needsUpdate())
                    <p class="pt-2 text-sm text-red-700">Toujours active et traitée jusqu'à {{ $item->global_year }} : à mettre à jour.</p>
                @endif

                <div class="grid grid-cols-2 xl:grid-cols-4 populate-fields pt-2">
                    @foreach (App\Models\PopulateItem::STATUSES as $name => $label)
                        <x-admin.populate-field :class="$box" :item="$item" :name="$name" :label="$label" :options="$states" :colors="$colors" :edit="$canEdit" />
                    @endforeach
                    <div class="{{ $box }}">
                        <div class="populate-label text-gray-600">Ouvrages</div>
                        <div>{{ $counts['total'] }}{{ $counts['total'] ? ' (' . $counts['verified'] . ' ' . ($counts['verified'] > 1 ? 'vérifiés' : 'vérifié') . ')' : '' }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 xl:grid-cols-4 populate-fields pt-2 text-sm">
                    <x-admin.populate-field :class="$box" :item="$item" name="excel_files" label="Fichiers Excel transmis" type="text" :edit="$canEdit" />
                    <x-admin.populate-field :class="$box" :item="$item" name="v1_files" label="Fichiers COL V1" type="text" :edit="$canEdit" />
                    <x-admin.populate-field :class="$box" :item="$item" name="v1_status" label="Statut site V1" :options="$states" :colors="$colors" :edit="$canEdit" />
                    <x-admin.populate-field :class="$box" :item="$item" name="v1_year" label="Statut V1, jusqu'à" type="year" :edit="$canEdit" />
                </div>

                <h4 class="pt-2 pb-2 font-semibold">Commentaires</h4>
                @forelse ($item->comments as $comment)
                    <div wire:key="comment-{{ $comment->id }}" class="border border-gray-200 rounded p-2 mb-2 text-sm {{ $comment->is_settled ? 'bg-gray-100 text-gray-500' : '' }}">
                        <div class="text-xs text-gray-600">
                            {{ $comment->authorName() }}, {{ $comment->created_at?->format('d/m/Y') }}{{ $comment->wasEdited() ? ', modifié le ' . $comment->updated_at->format('d/m/Y') : '' }}
                            · {{ $comment->is_settled ? 'réglé' : 'ouvert' }}
                            @if ($canEdit)
                                · <button type="button" wire:click="toggleSettled({{ $comment->id }})" class="text-yellow-800 border-b border-yellow-600">{{ $comment->is_settled ? 'Rouvrir' : 'Marquer réglé' }}</button>
                            @endif
                            @if ($comment->isEditableBy(auth()->user()) && $editingId !== $comment->id)
                                · <button type="button" wire:click="editComment({{ $comment->id }})" class="text-yellow-800 border-b border-yellow-600">Modifier</button>
                            @endif
                        </div>
                        @if ($editingId === $comment->id)
                            <form wire:submit="saveComment" class="pt-2">
                                <textarea wire:model="editingText" rows="4" aria-label="Modifier le commentaire" class="border border-gray-400 rounded py-1 text-sm w-full"></textarea>
                                @error('editingText') <div class="text-red-700">{{ $message }}</div> @enderror
                                <button type="submit" class="text-yellow-800 border-b border-yellow-600">Enregistrer</button> ·
                                <button type="button" wire:click="cancelEdit" class="text-yellow-800 border-b border-yellow-600">Annuler</button>
                            </form>
                        @else
                            <div class="populate-text">{{ $comment->content }}</div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm italic">Aucun commentaire.</p>
                @endforelse

                <form wire:submit="addComment" wire:key="new-comment-{{ $item->id }}" class="pt-2 text-sm">
                    <textarea wire:model="newComment" rows="3" placeholder="Nouveau commentaire…" aria-label="Nouveau commentaire" class="border border-gray-400 rounded py-1 text-sm w-full"></textarea>
                    @error('newComment') <div class="text-red-700">{{ $message }}</div> @enderror
                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <label for="new-assigned">Personne en action :</label>
                        <select id="new-assigned" wire:model="newAssigned" class="border border-gray-400 rounded py-1 pr-8 text-sm">
                            <option value="">ne pas changer</option>
                            <option value="personne">aucune</option>
                            @foreach ($assignable as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" wire:loading.attr="disabled" wire:target="addComment" class="bg-blue-400 text-white p-2 rounded text-sm">Commenter</button>
                    </div>
                    @error('newAssigned') <div class="text-red-700">{{ $message }}</div> @enderror
                </form>

                {{-- Lien caché pour l'instant, trop dangereux : suppression définitive de la ligne et de ses commentaires.
                @if ($canEdit)
                    <div class="pt-6 text-sm">
                        <button type="button" wire:click="deleteItem" class="text-red-700 border-b border-red-800"
                                wire:confirm="Retirer « {{ $item->fullName() }} » du suivi, avec ses commentaires ? La fiche de la base n'est pas touchée.">Retirer cette ligne du suivi</button>
                    </div>
                @endif
                --}}
            @elseif ($itemId)
                <p class="italic">Cette ligne n'existe pas ou n'existe plus.</p>
                <button type="button" wire:click="close" class="text-sm text-yellow-800 border-b border-yellow-600">Retour à la liste</button>
            @else
                <p class="italic text-gray-600">Choisir une ligne dans la liste.</p>
            @endif
        </div>
    </div>
</div>
