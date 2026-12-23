<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Collections : années incohérentes
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Collections et ensembles dont les années de création ou de fin ne correspondent pas aux publications rattachées :
                    {{ $rows->count() }} collection(s).<br />
                    Cas détectés : création postérieure à la première publication, fin antérieure à la dernière publication,
                    ou création postérieure à la fin. L'erreur peut venir de la collection ou de la date de parution d'une publication.<br />
                    Seules les publications parues, à l'année connue, sont comparées ; une année de création ou de fin non renseignée n'est pas signalée.
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                @if ($rows->isEmpty())
                    <div class="p-2 bg-green-100 border border-green-800 rounded">Aucune incohérence détectée.</div>
                @else
                    <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                        <thead>
                            <tr class="bg-blue-50">
                                <th class="p-1">Collection</th>
                                <th class="p-1">Éditeur</th>
                                <th class="p-1">Création</th>
                                <th class="p-1">Fin</th>
                                <th class="p-1">Publications hors période</th>
                                @if (auth()->user()->hasGuestRole())
                                    <th class="p-1">Correction</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr class="border border-blue-500">
                                    <td class="py-1 px-2 border border-blue-500">
                                        <x-admin.link lien='/collections/{{ $row->collection->slug }}'>{{ $row->collection->name }}</x-admin.link>
                                        <span class="text-xs text-gray-500">(#{{ $row->collection->id }})</span>
                                    </td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $row->collection->publisher?->name ?? 'éditeur non renseigné' }}</td>
                                    <td class="py-1 px-2 border border-blue-500 text-center {{ $row->reversed || $row->early->isNotEmpty() ? 'font-semibold text-red-700' : '' }}">{{ $row->collection->year_start ?: '?' }}</td>
                                    <td class="py-1 px-2 border border-blue-500 text-center {{ $row->reversed || $row->late->isNotEmpty() ? 'font-semibold text-red-700' : '' }}">{{ $row->collection->year_end ?: '-' }}</td>
                                    <td class="py-1 px-2 border border-blue-500">
                                        @if ($row->reversed)
                                            <div>Création postérieure à la fin</div>
                                        @endif
                                        {{-- Avant la création : la plus ancienne ; après la fin : la plus récente --}}
                                        @foreach (['avant la création' => [$row->early, $row->early->first()], 'après la fin' => [$row->late, $row->late->last()]] as $label => [$list, $extreme])
                                            @if ($extreme)
                                                <div>
                                                    {{ $list->count() }} {{ $label }} :
                                                    <span class="font-mono">{{ $extreme->approximate_parution }}</span>
                                                    <x-admin.link lien='/publications/{{ $extreme->slug }}'>{{ $extreme->name }}</x-admin.link>
                                                    <span class="text-xs text-gray-500">(#{{ $extreme->id }})</span>
                                                    @if ($list->count() > 1)
                                                        , ...
                                                    @endif
                                                </div>
                                            @endif
                                        @endforeach
                                    </td>
                                    @if (auth()->user()->hasGuestRole())
                                        <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                                            <x-admin.link-ext lien='/filament/collections/{{ $row->collection->id }}'>fiche</x-admin.link-ext>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
