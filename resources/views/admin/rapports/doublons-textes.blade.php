<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Doublons de textes
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Rapport non critique : textes vraisemblablement saisis plusieurs fois (souvent lors de l'import initial),
                    à fusionner en un seul texte.<br />
                    Sont comparés les textes d'un même auteur ou d'auteurs reliés par la relation référence / signature, non rattachés au même parent :
                    même titre français (et même titre VO, même date VO et mêmes traducteurs pour un texte traduit), sans tenir compte de la casse, des accents et des tirets.<br />
                    <b>Doublons certains</b> : rien ne diffère. <b>Doublons probables</b> : rien ne diffère, mais une information manque d'un côté (l'écart est indiqué) ; à vérifier avant fusion.<br />
                    Les textes qui diffèrent vraiment (titre, signature, traducteur...) sont des variantes : voir le rapport des variantes potentiellement manquantes.
                </div>
            </div>

            @foreach ([
                ['Doublons certains', $certain],
                ['Doublons probables', $probable],
            ] as [$caption, $groups])
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                    <div class="p-2 text-xl border-b border-yellow-800 mb-2">{{ $caption }} : {{ $groups->count() }} groupe(s)</div>
                    @if ($groups->isEmpty())
                        <div class="p-2 bg-green-100 border border-green-800 rounded">Aucun cas détecté.</div>
                    @else
                        <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                            <thead>
                                <tr class="bg-blue-50">
                                    <th class="p-1">Textes</th>
                                    <th class="p-1">Écart et fusion</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($groups as $group)
                                    @foreach ($group['titles'] as $title)
                                        @php
                                            // Séparation des groupes en bleu continu, des textes d'un même groupe en gris pointillé
                                            $edge = fn (bool $outer) => $outer ? '2px solid #1e40af' : '1px dotted #9ca3af';
                                            $rowStyle = "border-top: {$edge($loop->first)}; border-bottom: {$edge($loop->last)};";
                                        @endphp
                                        <tr>
                                            <td class="py-1 px-2 border border-blue-500" style="{{ $rowStyle }}">
                                                <x-admin.title-summary :title="$title">
                                                    @if (filled($title->title_vo)) — VO « {{ $title->title_vo }} »@endif
                                                    @if ($title->parent_id && $title->parent_id !== $title->id) — variante de #{{ $title->parent_id }}@endif
                                                </x-admin.title-summary>
                                            </td>
                                            @if ($loop->first)
                                                <td class="py-1 px-2 border border-blue-500 align-top" style="border-top: 2px solid #1e40af; border-bottom: 2px solid #1e40af;" rowspan="{{ $group['titles']->count() }}">
                                                    {{ $group['gaps'] ? 'manque d\'un côté : ' . implode(', ', $group['gaps']) : '' }}
                                                    <div class="mt-1">
                                                        <x-admin.link lien='/admin/formulaires/fusionner-textes?titres={{ implode(",", $group["ids"]) }}'>fusionner</x-admin.link>
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
