<div class="p-6 bg-white rounded shadow">
    @if ($message)
        <div class="mb-4 p-2 text-sm text-green-800 bg-green-100 border border-green-800 rounded">{{ $message }}</div>
    @endif

    <label class="text-sm block mb-1 font-semibold">Collection à basculer en V2 beta</label>
    <input type="text" wire:model.live.debounce.400ms="search" placeholder="Nom, extrait, slug ou id…" autocomplete="off"
           class="w-full border rounded bg-yellow-100 max-w-xl">

    @if (count($results))
        <table class="table-auto border-collapse border border-blue-800 w-full text-sm mt-2 max-w-2xl">
            <thead>
                <tr class="bg-blue-50">
                    <th class="p-1">Collection</th>
                    <th class="p-1">Début</th>
                    <th class="p-1">V2 beta</th>
                    <th class="p-1">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($results as $r)
                    <tr class="border border-blue-500" wire:key="result-{{ $r['id'] }}">
                        <td class="py-1 px-2 border border-blue-500">{{ $r['label'] }} <span class="text-xs text-gray-500">(#{{ $r['id'] }})</span></td>
                        <td class="py-1 px-2 border border-blue-500 text-center">{{ $r['year_start'] }}</td>
                        <td class="py-1 px-2 border border-blue-500 text-center">
                            @if ($r['is_in_v2beta'])
                                <span class="text-green-800 font-semibold">Oui</span>
                            @else
                                <span class="text-gray-500">Non</span>
                            @endif
                        </td>
                        <td class="py-1 px-2 border border-blue-500">
                            @if ($r['is_in_v2beta'])
                                <span class="text-xs text-gray-500 italic">Déjà en V2 beta</span>
                            @else
                                <button wire:click="activate({{ $r['id'] }})" wire:confirm="Basculer « {{ $r['label'] }} » en V2 beta ?"
                                        class="bg-blue-400 text-white p-2 rounded text-sm">
                                    Insérer en V2
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif (trim($search) !== '')
        <div class="text-xs text-gray-500 mt-1">Aucun résultat pour « {{ $search }} ».</div>
    @endif
</div>
