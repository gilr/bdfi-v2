<x-app-layout>
    <!-- Labs : ouvrages affichables en livre 3D (couverture, 4e et dos disponibles) -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/labs">Labs - essais divers</a> &rarr;
            Livres en 3D
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">

                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    <p>Ouvrages dont la fiche indique une couverture, une 4e de couverture et un dos.
                       Cliquer sur une ligne pour afficher le livre en volume, puis le faire tourner à la souris ou au doigt.</p>
                    <p>Les tranches des pages ne sont pas scannées : elles dépendent de l'année de parution
                       (« ancien » avant 1970, « moyen » de 1970 à 1989, « clair » ensuite ou si l'année est inconnue).</p>
                </div>

                <div class="p-2 text-xl">{{ count($publications) }} ouvrage(s)</div>

                <table class="table-auto border-collapse border border-blue-800 w-full">
                    <thead>
                        <tr class="bg-blue-50">
                            <th class="p-1">Titre</th>
                            <th class="p-1">Éditeur</th>
                            <th class="p-1">Collection</th>
                            <th class="p-1">Année</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($publications as $publication)
                        @php
                            $cover = fn ($file) => 'https://www.bdfi.info/couvs/' . InitialeCouv($file) . '/' . $file . '.jpg';
                            $collection = $publication->collections->first();
                            $year = substr($publication->approximate_parution ?? '', 0, 4);
                            // Jeu de tranches selon l'ancienneté du papier (à affiner)
                            $pages = (! $year || $year === '0000' || $year >= 1990) ? 'clair' : ($year >= 1970 ? 'moyen' : 'ancien');
                        @endphp
                        <tr class="border border-blue-500 cursor-pointer hover:bg-yellow-100"
                            onclick="this.querySelector('[data-livre3d]').click()">
                            <td class="py-1 px-2 border border-blue-500">
                                <x-front.livre-3d class="text-yellow-800 hover:text-purple-700"
                                    :front="$cover($publication->cover_front)"
                                    :back="$cover($publication->cover_back)"
                                    :spine="$cover($publication->cover_spine)"
                                    :pages="$pages">{{ $publication->name }}</x-front.livre-3d>
                            </td>
                            <td class="py-1 px-2 border border-blue-500">{{ $publication->publisher?->name }}</td>
                            <td class="py-1 px-2 border border-blue-500">
                                @if ($collection)
                                    {{ $collection->name }}@if ($collection->pivot->number) n° {{ $collection->pivot->number }}@endif
                                @endif
                            </td>
                            <td class="py-1 px-2 border border-blue-500">{{ ($year && $year !== '0000') ? $year : '' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
