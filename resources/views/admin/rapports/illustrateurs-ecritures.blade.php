@php
    $cell = 'py-1 px-2 border border-blue-500';
    $sections = [
        'damaged' => ['Textes abîmés', 'Restes d\'anciens imports : texte coupé, code HTML, caractère parasite. À réparer en premier : leurs noms ne sont pas analysés dans les autres tableaux.'],
        'inverted' => ['Noms inversés', 'Écrits « NOM Prénom » au lieu de « Prénom Nom ». Vérifier les accents de la proposition.'],
        'separators' => ['Séparateurs entre plusieurs noms', 'Écriture retenue : « A et B », « A, B et C ». Attention, une virgule ou un « & » peuvent faire partie du nom d\'une société, ou précéder une agence.'],
        'copyright' => ['Signe copyright à remplacer', '« (c) » devient « © », comme à l\'affichage sur le site.'],
        'unknown' => ['Inconnus mal notés', 'Un illustrateur inconnu se note « ? », seul. Un « ? » devant un nom est le plus souvent un « © » perdu (agence, studio, marque).'],
        'variants' => ['Même nom, écritures différentes', 'Seuls changent la casse, les accents, les points, l\'ordre des mots, « © » ou « .com ». La plus fréquente est en tête, mais n\'est pas forcément la bonne. « Garder cette écriture » l\'applique aux publications des autres lignes du cas.'],
        'lookalikes' => ['Noms presque identiques', 'Une ou deux lettres d\'écart : faute de frappe probable, mais ce peut être deux personnes différentes. « Garder cette écriture » l\'applique aux publications de l\'autre ligne.'],
        'ambiguous' => ['Séparateurs au sens à préciser', '« © Illustrateur / Studio » est accepté. Ailleurs, « / » et « + » séparent tantôt deux personnes, tantôt une personne et son agence, tantôt une image et sa mise en page : la proposition ne corrige que le « © » et les « & », le reste est à voir au cas par cas.'],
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
                    Convention : « Prénom Nom » ; « A et B », « A, B et C » pour plusieurs personnes ; « © Studio » pour une agence, une marque
                    ou une société, « © Illustrateur / Studio » pour les deux ; « ? » pour un inconnu, « n/a » pour sans objet.<br />
                    Les propositions sont à vérifier. « Modifier » applique la proposition à toutes les publications de la ligne ;
                    sinon, le lien d'une publication ouvre son formulaire.
                </div>
                @if (session('status') && empty($report[session('section')]))
                    <div class="p-2 mt-2 border border-green-800 bg-green-100 rounded">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="p-2 mt-2 border border-red-800 bg-red-100 rounded">{{ session('error') }}</div>
                @endif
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
                        @if (session('status') && session('section') === $key)
                            <div class="p-2 mt-2 border border-green-800 bg-green-100 rounded">{{ session('status') }}</div>
                        @endif
                        <table class="table-auto border-collapse border border-blue-800 w-full text-sm mt-2">
                            @if (in_array($key, ['variants', 'lookalikes']))
                                <tr class="bg-blue-50"><th class="p-1">Écritures</th></tr>
                                @foreach ($report[$key] as $row)
                                    <tr>
                                        <td class="{{ $cell }}">
                                            @foreach ($row['spellings'] as $i => $spelling)
                                                <div class="py-1">
                                                    @include('admin.rapports._illustrateurs-modifier', [
                                                        'choice' => $row['choices'][$i],
                                                        'label' => 'garder cette écriture',
                                                        'replaced' => array_diff(array_column($row['spellings'], 'text'), [$spelling['text']]),
                                                    ])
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
                                    <th class="p-1">Proposition</th>
                                    <th class="p-1">Publications</th>
                                </tr>
                                @foreach ($report[$key] as $row)
                                    <tr>
                                        <td class="{{ $cell }}">
                                            <span class="font-semibold">{{ $row['text'] }}</span>
                                            @if ($row['note'])<span class="text-xs text-gray-500">({{ $row['note'] }})</span>@endif
                                        </td>
                                        <td class="{{ $cell }}">
                                            {{ $row['proposal'] ?? 'à voir' }}
                                            @foreach ($row['choices'] as $choice)
                                                @include('admin.rapports._illustrateurs-modifier', ['label' => 'modifier'])
                                            @endforeach
                                        </td>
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
