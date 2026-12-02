<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Publications datées avant leurs textes
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">

                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Publications dont la date est antérieure à celle d'un texte qu'elles contiennent (première parution française ou copyright) :
                    {{ count($rows) }} cas.<br />
                    Soit la date de la publication est trop ancienne, soit celle du texte est trop récente (ou le texte n'est pas le bon).
                    Seules les antériorités certaines sont listées (les dates inconnues ou « circa » ne sont pas comparées, ni les ouvrages
                    « jamais parus »). « Publication » ouvre le formulaire de modification de la publication, « texte » celui du texte.
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                @if (count($rows) === 0)
                    <div class="p-2 bg-green-100 border border-green-800 rounded">Aucune incohérence détectée.</div>
                @else
                    <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                        <thead>
                            <tr class="bg-blue-50">
                                <th class="p-1">Publication</th>
                                <th class="p-1">Texte</th>
                                <th class="p-1">Incohérence</th>
                                <th class="p-1">Correction</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $r)
                                <tr class="border border-blue-500">
                                    <td class="py-1 px-2 border border-blue-500">
                                        <span class="font-semibold">{{ $r->publication }}</span>
                                        <span class="text-xs text-gray-500">#{{ $r->publication_id }}</span><br />
                                        <span class="text-xs italic text-red-700">{{ $r->publisher }}</span>
                                        <span class="font-mono text-xs">{{ $r->pub_date }}</span>
                                    </td>
                                    <td class="py-1 px-2 border border-blue-500">
                                        <span class="font-semibold">{{ $r->title }}</span>
                                        <span class="text-xs text-gray-500">#{{ $r->title_id }}</span><br />
                                        <span class="font-mono text-xs">fr {{ $r->copyright_fr ?: '?' }} · VO {{ $r->copyright ?: '?' }}</span>
                                    </td>
                                    <td class="py-1 px-2 border border-blue-500">
                                        @foreach ($r->problems as $problem)
                                            <div>{{ $problem }}</div>
                                        @endforeach
                                    </td>
                                    <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                                        <x-admin.link lien='/admin/formulaires/modifier-publication?id={{ $r->publication_id }}'>publication</x-admin.link>
                                        · <x-admin.link lien='/admin/formulaires/modifier-oeuvre?id={{ $r->title_id }}'>texte</x-admin.link>
                                        · <x-admin.link lien='/admin/formulaires/modifier-sommaire?id={{ $r->publication_id }}'>sommaire</x-admin.link>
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
