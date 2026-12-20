<div class="p-6 bg-white rounded shadow">
    @if ($message)
        <div class="mb-4 p-2 text-sm text-green-800 bg-green-100 border border-green-800 rounded">{{ $message }}</div>
    @endif

    <div class="flex gap-2 items-center">
        <button wire:click="analyse" wire:loading.attr="disabled" class="bg-blue-400 text-white p-2 rounded text-sm">
            Analyser (sans rien modifier)
        </button>
        @if ($differences !== null && $total > 0)
            <button wire:click="fix" wire:loading.attr="disabled"
                    wire:confirm="Corriger les compteurs de {{ $total }} fiche(s) ?"
                    class="bg-red-600 text-white p-2 rounded text-sm">
                Corriger les {{ $total }} écart(s)
            </button>
        @endif
        <span wire:loading class="text-sm text-gray-500 italic">Calcul en cours…</span>
    </div>

    @if ($differences !== null)
        @if ($total === 0)
            <div class="mt-4 text-sm text-green-800">Aucun écart : tous les compteurs sont justes.</div>
        @else
            <div class="mt-4 text-sm">
                {{ $total }} fiche(s) en écart{{ $total > count($differences) ? ', dont les ' . count($differences) . ' premières :' : ' :' }}
            </div>
            <table class="table-auto border-collapse border border-blue-800 w-full text-sm mt-2 max-w-4xl">
                <thead>
                    <tr class="bg-blue-50">
                        <th class="p-1">Fiche</th>
                        <th class="p-1">Œuvres (enregistré → juste)</th>
                        <th class="p-1">Traductions (enregistré → juste)</th>
                        <th class="p-1">Auteur</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($differences as $d)
                        <tr class="border border-blue-500" wire:key="diff-{{ $d['id'] }}">
                            <td class="py-1 px-2 border border-blue-500">
                                <a class="text-blue-800 hover:underline" href="/auteurs/{{ $d['slug'] }}">{{ trim($d['first_name'] . ' ' . $d['name']) }}</a>
                                <span class="text-xs text-gray-500">(#{{ $d['id'] }})</span>
                            </td>
                            @foreach (['titles', 'translations'] as $counter)
                                @php($stored = (int) $d[$counter . '_count'])
                                @php($expected = (int) $d[$counter . '_expected'])
                                <td class="py-1 px-2 border border-blue-500 text-center {{ $stored !== $expected ? 'bg-yellow-100' : '' }}">
                                    {{ $stored === $expected ? $stored : "$stored → $expected" }}
                                </td>
                            @endforeach
                            <td class="py-1 px-2 border border-blue-500 text-center">
                                @if (! $d['is_author'] && $d['titles_expected'] > 0)
                                    <span class="bg-yellow-100">non → oui</span>
                                @else
                                    {{ $d['is_author'] ? 'oui' : 'non' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</div>
