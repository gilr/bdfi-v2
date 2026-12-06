<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Publications sans contenu
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">

                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Publications sans aucun contenu (aucun texte dans leur sommaire) : {{ $publications->total() }} publication(s).<br />
                    Le contenu principal (équivalent du titre de la publication) est indispensable : il se rattache ou se crée avec le formulaire de sommaire
                    (« Sommaire »). Cas fréquent : publication dupliquée dans Filament, qui ne recopie pas les liens vers les textes.
                    Les ouvrages « jamais parus » ne sont pas listés, et les ouvrages « annoncés » sont à part, en bas de page (non critiques).
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                @if ($publications->isEmpty())
                    <div class="p-2 bg-green-100 border border-green-800 rounded">Aucune publication sans contenu.</div>
                @else
                    <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                        <thead>
                            <tr class="bg-blue-50">
                                <th class="p-1">Publication</th>
                                <th class="p-1">Éditeur</th>
                                <th class="p-1">Date</th>
                                <th class="p-1">État</th>
                                <th class="p-1">Analyse</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($publications as $p)
                                <tr class="border border-blue-500">
                                    <td class="py-1 px-2 border border-blue-500">
                                        {{ $p->name }}
                                        <span class="text-xs italic text-red-700">{{ $p->authors->map(fn ($a) => trim($a->first_name . ' ' . $a->name))->implode(', ') }}</span>
                                        <span class="text-xs text-gray-500">(#{{ $p->id }})</span>
                                    </td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $p->publisher?->name }}</td>
                                    <td class="py-1 px-2 border border-blue-500 font-mono">{{ $p->approximate_parution }}</td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $p->status->getLabel() }}</td>
                                    <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                                        <x-admin.link lien='/admin/formulaires/modifier-sommaire?id={{ $p->id }}'>sommaire</x-admin.link>
                                        @if (auth()->user()->hasGuestRole())
                                            · <x-admin.link-ext lien='/filament/publications/{{ $p->id }}'>fiche</x-admin.link-ext>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-2">{{ $publications->links() }}</div>
                @endif
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-blue-800 bg-blue-50 rounded-lg p-2 mb-2">
                    Ouvrages <b>annoncés</b> sans contenu : {{ $announced->count() }} publication(s), <b>non critique</b> (non compté en page d'accueil).<br />
                    Normal si le contenu est un inédit, qu'on ne rattache pas encore pour ne pas l'afficher dans les bibliographies des auteurs.
                    À examiner si le texte existe déjà dans la base.
                </div>
                @if ($announced->isEmpty())
                    <div class="p-2 bg-green-100 border border-green-800 rounded">Aucun ouvrage annoncé sans contenu.</div>
                @else
                    <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                        <thead>
                            <tr class="bg-blue-50">
                                <th class="p-1">Publication</th>
                                <th class="p-1">Éditeur</th>
                                <th class="p-1">Date</th>
                                <th class="p-1">Analyse</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($announced as $p)
                                <tr class="border border-blue-500">
                                    <td class="py-1 px-2 border border-blue-500">
                                        {{ $p->name }}
                                        <span class="text-xs italic text-red-700">{{ $p->authors->map(fn ($a) => trim($a->first_name . ' ' . $a->name))->implode(', ') }}</span>
                                        <span class="text-xs text-gray-500">(#{{ $p->id }})</span>
                                    </td>
                                    <td class="py-1 px-2 border border-blue-500">{{ $p->publisher?->name }}</td>
                                    <td class="py-1 px-2 border border-blue-500 font-mono">{{ $p->approximate_parution }}</td>
                                    <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                                        <x-admin.link lien='/admin/formulaires/modifier-sommaire?id={{ $p->id }}'>sommaire</x-admin.link>
                                        @if (auth()->user()->hasGuestRole())
                                            · <x-admin.link-ext lien='/filament/publications/{{ $p->id }}'>fiche</x-admin.link-ext>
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
