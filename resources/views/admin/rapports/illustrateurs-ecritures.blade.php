@php
    $cell = 'py-1 px-2 border border-blue-500';
    $sections = [
        'damaged' => ['Textes abîmés', 'Restes d\'anciens imports : texte coupé, code HTML, caractère parasite. À réparer en premier : leurs noms ne sont pas analysés dans les autres tableaux.'],
        'inverted' => ['Noms inversés', 'Écrits « NOM Prénom » au lieu de « Prénom Nom ». Vérifier les accents de la proposition.'],
        'separators' => ['Séparateurs à remplacer par « & »', 'Virgule, point-virgule ou « et ». La virgule peut aussi faire partie du nom d\'une société, ou précéder une agence.'],
        'unknown' => ['Inconnus mal notés', 'Un illustrateur inconnu se note « ? », seul.'],
        'variants' => ['Même nom, écritures différentes', 'Seuls changent la casse, les accents, les points, l\'ordre des mots, « (c) » ou « .com ». La plus fréquente est en tête, mais n\'est pas forcément la bonne.'],
        'lookalikes' => ['Noms presque identiques', 'Une ou deux lettres d\'écart : faute de frappe probable, mais ce peut être deux personnes différentes.'],
        'ambiguous' => ['Séparateurs au sens à préciser', '« / » et « + » séparent tantôt deux personnes, tantôt une personne et son agence, tantôt une image et sa mise en page. À ne pas corriger tant que la convention n\'est pas fixée.'],
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Écritures des illustrateurs
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Écritures à corriger dans les champs « illustrateur de couverture » et « illustrateurs intérieurs » des publications.<br />
                    Convention : « Prénom Nom », « & » entre deux personnes, « (c)Agence » pour une agence ou une société,
                    « ? » pour un inconnu, « n/a » pour sans objet.<br />
                    Les propositions sont à vérifier ; ce rapport ne modifie rien.
                </div>
                <table class="table-auto border-collapse border border-blue-800 text-sm mt-2">
                    @foreach ($sections as $key => [$label])
                        <tr>
                            <td class="{{ $cell }}"><a href="#{{ $key }}">{{ $label }}</a></td>
                            <td class="{{ $cell }} text-right {{ $report[$key] ? 'bg-yellow-100 font-semibold' : '' }}">{{ count($report[$key]) }}</td>
                        </tr>
                    @endforeach
                </table>
                @if (! array_filter($report))
                    <div class="mt-4 p-2 bg-green-100 border border-green-800 rounded">Aucune écriture à corriger.</div>
                @endif
            </div>

            @foreach ($sections as $key => [$label, $help])
                @if ($report[$key])
                    <div id="{{ $key }}" class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                        <div class="font-semibold">{{ $label }} : {{ count($report[$key]) }}</div>
                        <div class="text-sm">{{ $help }}</div>
                        <table class="table-auto border-collapse border border-blue-800 w-full text-sm mt-2">
                            @if (in_array($key, ['variants', 'lookalikes']))
                                <tr class="bg-blue-50"><th class="p-1">Écritures</th></tr>
                                @foreach ($report[$key] as $row)
                                    <tr>
                                        <td class="{{ $cell }}">
                                            @foreach ($row['spellings'] as $spelling)
                                                <div>
                                                    <span class="font-semibold">{{ $spelling['text'] }}</span> :
                                                    @include('admin.rapports._illustrateurs-publications', ['ids' => $spelling['ids']])
                                                </div>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr class="bg-blue-50">
                                    <th class="p-1">Texte actuel</th>
                                    @if ($key !== 'ambiguous')<th class="p-1">Proposition</th>@endif
                                    <th class="p-1">Publications</th>
                                </tr>
                                @foreach ($report[$key] as $row)
                                    <tr>
                                        <td class="{{ $cell }}">
                                            <span class="font-semibold">{{ $row['text'] }}</span>
                                            @if ($row['note'])<span class="text-xs text-gray-500">({{ $row['note'] }})</span>@endif
                                        </td>
                                        @if ($key !== 'ambiguous')<td class="{{ $cell }}">{{ $row['proposal'] ?? 'à voir' }}</td>@endif
                                        <td class="{{ $cell }}">@include('admin.rapports._illustrateurs-publications', ['ids' => $row['ids']])</td>
                                    </tr>
                                @endforeach
                            @endif
                        </table>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</x-app-layout>
