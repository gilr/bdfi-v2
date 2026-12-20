@php
    use App\Bdfi\Reports\TranslatorLinkPreview as P;

    $sections = [
        [P::AMBIGUOUS, 'Plusieurs fiches possibles', 'Le nom correspond à plusieurs fiches auteurs : il faudra choisir (ou fusionner les fiches en double).', true],
        [P::ILLEGIBLE, 'Format non reconnu', "Ni fiche trouvée, ni nom de famille en capitales en tête : nom écrit « Prénom Nom » ou en minuscules, ou libellé qui n'est pas un nom. À corriger dans le champ « Nom des traducteurs » de l'œuvre avant la migration (un nom sans prénom s'écrit tout en capitales).", true],
        [P::APPROX, 'Rattachement à vérifier', 'Une seule fiche trouvée, mais en ignorant les accents ou les tirets, en inversant prénom et nom, ou à partir des initiales du prénom.', true],
        [P::CREATE, 'Fiches « non auteur » à créer', "Aucune fiche auteur : une fiche minimale serait créée. Les lignes avec une remarque (nom de famille repris du nom précédent, prénom en initiales, nom seul, plusieurs écritures) sont en tête.", true],
        [P::FOUND, 'Rattachés à une fiche existante', 'Correspondance exacte (casse et espaces ignorés) avec le nom BDFI ou le « NOM Prénom » d\'une fiche.', false],
    ];
    $notesOf = function (array $group) {
        $notes = $group['notes'];
        if ($group['inherited'] !== []) {
            $notes[] = 'nom de famille repris pour « ' . implode(' », « ', $group['inherited']) . ' »';
        }
        if (count($group['spellings']) > 1) {
            $notes[] = count($group['spellings']) . ' écritures';
        }
        return $notes;
    };
    $titleCounts = [
        ['Œuvres avec un traducteur renseigné', $titles['labelled']],
        ['… dont « ? » seulement (laissées en texte)', $titles['unknown_only']],
        ['… dont un « ? » parmi d\'autres noms', $titles['with_unknown']],
        ['… dont avec collaboration (« & », « et », virgule)', $titles['with_collab']],
        ['… dont avec révision (« + »)', $titles['with_revision']],
        ['Œuvres entièrement rattachables (fiches trouvées ou à créer)', $titles['ready']],
        ['Œuvres avec au moins un nom à vérifier, ambigu ou non reconnu', $titles['to_check']],
        ['Liens traducteur ↔ œuvre qui seraient créés', $titles['links']],
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Rattachement des traducteurs, à blanc
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Rapport <b>à blanc</b> (étape 1 du chantier traducteurs) : rien n'est modifié en base.
                    Il montre ce que donnerait le passage du champ texte « traducteurs » des œuvres à des liens vers les fiches auteurs.<br />
                    Lecture du libellé : « + » sépare la traduction de ses révisions successives ; « & », « et » et la virgule séparent les traducteurs d'une même étape ;
                    « ? » est un traducteur inconnu, laissé en texte. Un nom sans nom de famille (« CIMENT Jeannine et Michel ») reprend celui du nom précédent.<br />
                    Chaque nom est cherché dans la table auteurs, sur le nom BDFI et sur « NOM Prénom ». Sans fiche trouvée, une fiche « non auteur » serait créée.
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="p-2 text-xl border-b border-yellow-800 mb-2">Œuvres</div>
                <table class="table-auto border-collapse border border-blue-800 text-sm">
                    <tbody>
                        @foreach ($titleCounts as [$label, $count])
                            <tr>
                                <td class="py-1 px-2 border border-blue-500">{{ $label }}</td>
                                <td class="py-1 px-2 border border-blue-500 text-right">{{ number_format($count, 0, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="p-2 mt-2">
                    Noms distincts :
                    @foreach ($sections as [$status, $caption])
                        {{ $caption }} : <b>{{ count($names[$status]) }}</b>@if (! $loop->last) · @endif
                    @endforeach
                </div>
            </div>

            @foreach ($sections as [$status, $caption, $help, $open])
                @php
                    $groups = collect($names[$status]);
                    if ($status === P::CREATE) {
                        // Les fiches à créer avec une remarque d'abord
                        $groups = $groups->sortBy(fn ($g) => $notesOf($g) === [] ? 1 : 0, SORT_REGULAR, false)->values();
                    }
                @endphp
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                    <details @if ($open) open @endif>
                        <summary class="p-2 text-xl border-b border-yellow-800 mb-2 cursor-pointer">{{ $caption }} : {{ $groups->count() }} nom(s)</summary>
                        <div class="p-2 text-sm">{{ $help }}</div>
                        @if ($groups->isEmpty())
                            <div class="p-2 bg-green-100 border border-green-800 rounded">Aucun cas.</div>
                        @else
                            <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                                <thead>
                                    <tr class="bg-blue-50">
                                        <th class="p-1">Nom retenu</th>
                                        <th class="p-1">Écritures rencontrées</th>
                                        <th class="p-1">Fiche(s)</th>
                                        <th class="p-1">Œuvres (trad. / révis.)</th>
                                        <th class="p-1">Remarques</th>
                                        <th class="p-1">Exemples</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($groups as $group)
                                        <tr>
                                            <td class="py-1 px-2 border border-blue-500 font-semibold">{{ $group['name'] }}</td>
                                            <td class="py-1 px-2 border border-blue-500">{{ implode(' / ', $group['spellings']) }}</td>
                                            <td class="py-1 px-2 border border-blue-500">
                                                @foreach ($group['ids'] as $id)
                                                    @php $author = $authors[$id] ?? null; @endphp
                                                    @if ($author)
                                                        <x-admin.link-ext lien='/auteurs/{{ $author->slug }}'>{{ trim($author->first_name . ' ' . $author->name) }}</x-admin.link-ext>
                                                        @if (auth()->user()->hasGuestRole())
                                                            <span class="text-xs">(<x-admin.link-ext lien='/filament/authors/{{ $id }}'>{{ $id }}</x-admin.link-ext>)</span>
                                                        @endif
                                                        @if (! $loop->last)<br />@endif
                                                    @endif
                                                @endforeach
                                            </td>
                                            <td class="py-1 px-2 border border-blue-500 text-right">{{ $group['titles'] }} ({{ $group['translations'] }} / {{ $group['revisions'] }})</td>
                                            <td class="py-1 px-2 border border-blue-500">{{ implode(' ; ', $notesOf($group)) }}</td>
                                            <td class="py-1 px-2 border border-blue-500">
                                                @foreach ($group['samples'] as $titleId)
                                                    @php $title = $samples[$titleId] ?? null; @endphp
                                                    @if ($title)
                                                        <x-admin.link-ext lien='/oeuvres/{{ $title->slug }}'>{{ $title->name }}</x-admin.link-ext>
                                                        <span class="text-xs text-gray-500">({{ $title->translators }})</span>@if (! $loop->last)<br />@endif
                                                    @endif
                                                @endforeach
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </details>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
