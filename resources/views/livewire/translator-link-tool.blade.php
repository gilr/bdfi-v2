<div class="p-6 bg-white rounded shadow">
    @if ($message)
        <div class="mb-4 p-2 text-sm text-green-800 bg-green-100 border border-green-800 rounded">{{ $message }}</div>
    @endif
    @if ($error)
        <div class="mb-4 p-2 text-sm bg-red-100 border border-red-800 rounded">{{ $error }}</div>
    @endif

    <div class="flex gap-2 items-center">
        <button wire:click="simulate" wire:loading.attr="disabled" class="bg-blue-400 text-white p-2 rounded text-sm">
            Simuler (sans rien modifier)
        </button>
        @if ($plan && ($plan['add'] || $plan['remove']))
            <button wire:click="run" wire:loading.attr="disabled"
                    wire:confirm="Créer {{ count($plan['create']) }} fiche(s), ajouter {{ count($plan['add']) }} liaison(s) et en retirer {{ count($plan['remove']) }} ?"
                    class="bg-red-600 text-white p-2 rounded text-sm">
                Rattacher
            </button>
        @endif
        <span wire:loading class="text-sm text-gray-500 italic">Calcul en cours…</span>
    </div>

    @if ($plan)
        @php($cell = 'py-1 px-2 border border-blue-500')
        <table class="table-auto border-collapse border border-blue-800 text-sm mt-4">
            <tbody>
                @foreach ([
                    'Fiches « non auteur » à créer' => count($plan['create']),
                    'Liaisons œuvre / traducteur à ajouter' => count($plan['add']),
                    'Liaisons à retirer (le libellé a changé)' => count($plan['remove']),
                    'Liaisons déjà justes' => $plan['kept'],
                    'Noms sans rattachement possible (laissés en texte)' => count($plan['unresolved']),
                ] as $label => $count)
                    <tr>
                        <td class="{{ $cell }}">{{ $label }}</td>
                        <td class="{{ $cell }} text-right">{{ number_format($count, 0, ',', ' ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if (! $plan['add'] && ! $plan['remove'])
            <div class="mt-4 text-sm text-green-800">Rien à faire : toutes les liaisons correspondent aux libellés.</div>
        @endif

        @if ($plan['unresolved'])
            <div class="mt-6 font-semibold">Noms sans rattachement possible</div>
            <div class="text-sm">Plusieurs fiches possibles, nom qui n'est pas au format « NOM Prénom », ou nom trop long. À corriger dans le champ « Nom des traducteurs » de l'œuvre.</div>
            <table class="table-auto border-collapse border border-blue-800 text-sm mt-2">
                @foreach ($plan['unresolved'] as $name => $ids)
                    <tr>
                        <td class="{{ $cell }} font-semibold">{{ $name }}</td>
                        <td class="{{ $cell }}">
                            @foreach (array_slice($ids, 0, 5) as $id)
                                @if ($titles->has($id))
                                    <x-admin.link-ext lien='/filament/titles/{{ $id }}/edit'>{{ $titles[$id]->name }}</x-admin.link-ext>@if (! $loop->last), @endif
                                @endif
                            @endforeach
                            @if (count($ids) > 5) … ({{ count($ids) }} œuvres) @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($lookalikes)
            <div class="mt-6 font-semibold">Noms presque identiques : {{ count($lookalikes) }}</div>
            <div class="text-sm">
                Faute de frappe probable, ou deux personnes différentes. Si c'est une faute, corriger le champ
                « Nom des traducteurs » des œuvres <b>avant</b> de rattacher : sinon une fiche de trop sera créée.
            </div>
            <table class="table-auto border-collapse border border-blue-800 text-sm mt-2">
                <tr class="bg-blue-50"><th class="p-1">Fiche à créer</th><th class="p-1">Œuvres</th><th class="p-1">Ressemble à</th><th class="p-1">Œuvres</th></tr>
                @foreach ($lookalikes as $pair)
                    <tr>
                        <td class="{{ $cell }}">{{ $pair['name'] }}</td>
                        <td class="{{ $cell }} text-right">{{ $pair['titles'] }}</td>
                        <td class="{{ $cell }}">{{ $pair['other'] }}</td>
                        <td class="{{ $cell }} text-right">
                            @if ($pair['author_id'])
                                <x-admin.link-ext lien="/filament/authors/{{ $pair['author_id'] }}">fiche {{ $pair['author_id'] }}</x-admin.link-ext>
                            @else
                                {{ $pair['other_titles'] }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($plan['create'])
            <details class="mt-6">
                <summary class="font-semibold cursor-pointer">Fiches à créer : {{ count($plan['create']) }}</summary>
                <table class="table-auto border-collapse border border-blue-800 text-sm mt-2">
                    <tr class="bg-blue-50"><th class="p-1">Nom BDFI</th><th class="p-1">Nom</th><th class="p-1">Prénom</th><th class="p-1">Œuvres</th></tr>
                    @foreach (collect($plan['create'])->sortBy('nom_bdfi', SORT_NATURAL | SORT_FLAG_CASE) as $new)
                        <tr>
                            <td class="{{ $cell }}">{{ $new['nom_bdfi'] }}</td>
                            <td class="{{ $cell }}">{{ $new['name'] }}</td>
                            <td class="{{ $cell }}">{{ $new['first_name'] }}</td>
                            <td class="{{ $cell }} text-right">{{ $new['titles'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </details>
        @endif
    @endif
</div>
