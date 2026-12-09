<div class="p-6 bg-white rounded shadow">
    @if ($error)
        <div class="mb-4 p-2 text-sm text-red-800 bg-red-100 border border-red-600 rounded">{{ $error }}</div>
    @endif

    <div class="relative">
        <label class="text-sm block mb-1 font-semibold">Collection à réordonner</label>

        @if ($collectionId)
            <div class="flex flex-wrap items-center gap-2">
                <span class="bg-yellow-100 border rounded px-2 py-1 text-sm">
                    {{ $collectionLabel }} <span class="text-xs text-gray-500">(#{{ $collectionId }})</span>
                </span>
                <button type="button" wire:click="clear" class="text-sm text-red-600">changer</button>
            </div>
        @else
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="Rechercher par nom…" autocomplete="off"
                   class="w-full border rounded bg-yellow-100 max-w-xl">

            @if (count($results))
                <div class="bg-white border rounded shadow w-full max-w-xl" style="position:absolute; z-index:20; max-height:12rem; overflow-y:auto;">
                    @foreach ($results as $r)
                        <div wire:click="select({{ $r['id'] }})" wire:key="result-{{ $r['id'] }}"
                             class="p-1 border-b cursor-pointer text-sm">
                            {{ $r['label'] }} <span class="text-xs text-gray-500">(#{{ $r['id'] }})</span>
                        </div>
                    @endforeach
                </div>
            @elseif (trim($search) !== '')
                <div class="text-xs text-gray-500 mt-1">Aucun résultat pour « {{ $search }} ».</div>
            @endif
        @endif
    </div>

    @if ($collectionId)
        <div class="mt-4">
            <button wire:click="compute" class="bg-gray-300 px-4 py-2 border border-blue-800 rounded text-sm">Calculer le nouvel ordre</button>
        </div>
    @endif

    @if ($preview !== null)
        <div class="mt-4">
            @php($changedCount = collect($preview)->where('changed', true)->count())

            @if ($applied)
                <div class="mb-2 p-2 text-sm text-green-800 bg-green-100 border border-green-800 rounded">
                    Ordre appliqué : {{ $changedCount }} publication(s) modifiée(s).
                </div>
            @else
                <div class="mb-2 p-2 text-sm text-blue-800 bg-blue-100 border border-blue-700 rounded">
                    Aperçu du nouvel ordre (tri par date de parution puis par nom) : {{ $changedCount }} publication(s) seraient modifiées.
                </div>
            @endif

            <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                <thead>
                    <tr class="bg-blue-50">
                        <th class="p-1">Publication</th>
                        <th class="p-1">Date</th>
                        <th class="p-1">Numéro</th>
                        <th class="p-1">ISBN</th>
                        <th class="p-1">Ancien ordre</th>
                        <th class="p-1">Nouvel ordre</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($preview as $row)
                        <tr class="border border-blue-500 {{ $row['changed'] ? 'bg-yellow-50' : '' }}">
                            <td class="py-1 px-2 border border-blue-500">{{ $row['name'] }}</td>
                            <td class="py-1 px-2 border border-blue-500 font-mono">{{ $row['date'] }}</td>
                            <td class="py-1 px-2 border border-blue-500">{{ $row['number'] }}</td>
                            <td class="py-1 px-2 border border-blue-500 font-mono">{{ $row['isbn'] }}</td>
                            <td class="py-1 px-2 border border-blue-500 text-center">{{ $row['old_order'] }}</td>
                            <td class="py-1 px-2 border border-blue-500 text-center {{ $row['changed'] ? 'font-bold text-red-700' : '' }}">{{ $row['new_order'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if (!$applied)
                @if ($changedCount > 0)
                    <div class="mt-2 flex items-center gap-2">
                        @if (auth()->user()?->hasProponentRole())
                            <button wire:click="apply" wire:confirm="Appliquer ce nouvel ordre ?" class="bg-blue-400 text-white p-2 rounded text-sm">
                                Appliquer
                            </button>
                        @else
                            <span class="text-xs text-gray-500 italic">Réservé aux contributeurs ou plus pour l'application.</span>
                        @endif
                        <span class="text-xs text-gray-500">
                            Ou faire manuellement depuis la <x-admin.link-ext lien="/filament/collections/{{ $collectionId }}">fiche</x-admin.link-ext>
                        </span>
                    </div>
                @else
                    <div class="mt-2 text-sm text-gray-500">Aucun changement nécessaire : l'ordre actuel est déjà correct.</div>
                @endif
            @endif
        </div>
    @endif
</div>
