<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Variantes de textes potentiellement manquantes
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Rapport non critique : textes d'un même auteur ou d'auteurs reliés par la relation référence / signature, non rattachés
                    au même parent, qui ont le même titre français (à l'article près, quand l'un au moins n'a pas de titre VO) ou le même titre VO,
                    mais qui diffèrent vraiment : titre (article compris), signature, traducteur ou traduction révisée.
                    Ce sont des variantes probables, à rattacher.<br />
                    Les textes identiques, ou qui ne diffèrent que par une information manquante, sont des doublons : voir le
                    <x-admin.link lien='/admin/rapports/doublons-textes'>rapport des doublons</x-admin.link>.<br />
                    Quand seule la date VO diffère, il peut s'agir d'une révision par l'auteur (ou d'une erreur de date) : ces cas sont listés à part.<br />
                    « Analyser » ouvre le formulaire de gestion des variantes sur le texte concerné ; « analyser avec le groupe » y propose en plus
                    les autres textes du groupe, à rattacher sans passer par la recherche.
                </div>
            </div>

            @foreach ([
                ['Variantes probables', $variants],
                ['Seule la date VO diffère', $voDate],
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
                                    <th class="p-1">Analyse</th>
                                    <th class="p-1">Différences</th>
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
                                            <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap; {{ $rowStyle }}">
                                                <x-admin.link lien='/admin/formulaires/gerer-variantes?titre={{ $title->id }}'>analyser</x-admin.link><br />
                                                <x-admin.link lien='/admin/formulaires/gerer-variantes?titre={{ $title->id }}&proposes={{ implode(",", array_diff($group["ids"], [$title->id])) }}'>analyser avec le groupe</x-admin.link>
                                            </td>
                                            @if ($loop->first)
                                                <td class="py-1 px-2 border border-blue-500 align-top" style="border-top: 2px solid #1e40af; border-bottom: 2px solid #1e40af;" rowspan="{{ $group['titles']->count() }}">
                                                    {{ implode(', ', $group['differences']) }}
                                                    @if ($group['gaps'])
                                                        <div class="text-xs text-gray-500">manque d'un côté : {{ implode(', ', $group['gaps']) }}</div>
                                                    @endif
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
