<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Textes : première parution française avant l'original
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">

                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Textes dont la date de première parution <span class="font-semibold">française</span> (« fr ») est antérieure au
                    <span class="font-semibold">copyright</span> (« VO », première publication originale) : {{ $titles->count() }} texte(s).<br />
                    Une traduction ne peut pas précéder l'original : l'une des deux dates est erronée. Seules les antériorités certaines
                    sont listées (les dates inconnues, « circa » ou avant notre ère ne sont pas comparées).
                    « Corriger » ouvre le formulaire de modification du texte.
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                @if ($titles->isEmpty())
                    <div class="p-2 bg-green-100 border border-green-800 rounded">Aucune incohérence détectée.</div>
                @else
                    <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                        <thead>
                            <tr class="bg-blue-50">
                                <th class="p-1">Texte</th>
                                <th class="p-1">1ère parution fr</th>
                                <th class="p-1">Copyright (VO)</th>
                                <th class="p-1">Correction</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($titles as $title)
                                <tr class="border border-blue-500">
                                    <td class="py-1 px-2 border border-blue-500"><x-admin.title-summary :title="$title" /></td>
                                    <td class="py-1 px-2 border border-blue-500 font-mono">{{ $title->copyright_fr }}</td>
                                    <td class="py-1 px-2 border border-blue-500 font-mono">{{ $title->copyright }}</td>
                                    <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                                        <x-admin.link lien='/admin/formulaires/modifier-oeuvre?id={{ $title->id }}'>corriger</x-admin.link>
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
