<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Collections mal ordonnées
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Collections dont les publications ne sont pas correctement ordonnées (table de liaison « collection_publication ») :
                    {{ $rows->count() }} collection(s).<br />
                    Cas détectés : au moins deux publications de la collection partagent le même ordre, ou l'une d'elles a un ordre à 0
                    (jamais ordonnée). Une collection d'une seule publication n'est jamais signalée.
                    Utilisez le bouton « réordonner » pour corriger.
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                @if ($rows->isEmpty())
                    <div class="p-2 bg-green-100 border border-green-800 rounded">Aucune collection mal ordonnée.</div>
                @else
                    <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                        <thead>
                            <tr class="bg-blue-50">
                                <th class="p-1">Collection</th>
                                <th class="p-1">Éditeur</th>
                                <th class="p-1">Publications</th>
                                <th class="p-1">Ordres distincts</th>
                                <th class="p-1">Dont ordre à 0</th>
                                <th class="p-1">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php($collection = $collections->get($row->collection_id))
                                <tr class="border border-blue-500">
                                    <td class="py-1 px-2 border border-blue-500">
                                        {{ $collection?->name ?? '(collection supprimée)' }}
                                        <span class="text-xs text-gray-500">(#{{ $row->collection_id }})</span>
                                    </td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $collection?->publisher?->name ?? 'éditeur non renseigné' }}</td>
                                    <td class="py-1 px-2 border border-blue-500 text-center">{{ $row->total }}</td>
                                    <td class="py-1 px-2 border border-blue-500 text-center">{{ $row->distinct_orders }}</td>
                                    <td class="py-1 px-2 border border-blue-500 text-center">{{ $row->zero_orders }}</td>
                                    <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                                        <x-admin.link lien="/admin/outils/reordonner-collection?collection={{ $row->collection_id }}">réordonner</x-admin.link>
                                        @if (auth()->user()->hasGuestRole())
                                            · <x-admin.link-ext lien='/filament/collections/{{ $row->collection_id }}'>fiche</x-admin.link-ext>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
