@php
    use App\Bdfi\Translators\TranslatorEditor;
    $cell = 'py-1 px-2 border border-blue-500';
    $table = 'table-auto border-collapse border border-blue-800 text-sm mt-2';
    $button = 'bg-red-600 text-white p-2 rounded text-sm';
    $shown = App\Livewire\TranslatorControlReport::SHOWN;
    $samples = App\Livewire\TranslatorControlReport::SAMPLES;
    $summary = [
        ['Noms sans fiche auteur', $createTotal],
        ['Noms à préciser (plusieurs fiches possibles, ou format non reconnu)', $unresolvedTotal],
        ['Liaisons à ajouter ou à retirer pour suivre le libellé', $staleTotal],
        ['Fiches auteurs aux compteurs faux', $differencesTotal],
    ];
@endphp
<div class="bg-white shadow-xl sm:rounded-lg p-4">
    @if ($message)
        <div class="mb-4 p-2 text-sm text-green-800 bg-green-100 border border-green-800 rounded">{{ $message }}</div>
    @endif
    @if ($error)
        <div class="mb-4 p-2 text-sm bg-red-100 border border-red-800 rounded">{{ $error }}</div>
    @endif
    <span wire:loading class="text-sm text-gray-500 italic">Calcul en cours…</span>

    <table class="{{ $table }}">
        @foreach ($summary as [$label, $count])
            <tr>
                <td class="{{ $cell }}">{{ $label }}</td>
                <td class="{{ $cell }} text-right {{ $count ? 'bg-yellow-100 font-semibold' : '' }}">{{ number_format($count, 0, ',', ' ') }}</td>
            </tr>
        @endforeach
        <tr>
            <td class="{{ $cell }}">Liaisons justes</td>
            <td class="{{ $cell }} text-right">{{ number_format($kept, 0, ',', ' ') }}</td>
        </tr>
    </table>

    @if (! $createTotal && ! $unresolvedTotal && ! $staleTotal && ! $differencesTotal)
        <div class="mt-4 text-sm text-green-800">Aucun écart : tous les traducteurs sont rattachés, tous les compteurs sont justes.</div>
    @elseif (! $canFix)
        <div class="mt-4 text-sm italic">Les corrections sont réservées aux administrateurs.</div>
    @endif

    @if ($createTotal)
        <div class="mt-6 font-semibold">Noms sans fiche auteur : {{ $createTotal }}</div>
        <div class="text-sm">
            Vérifier d'abord le nom : pour une faute de frappe, corriger l'œuvre. Sinon, créer la fiche « non auteur », qui sera rattachée à toutes les œuvres citées.
        </div>
        <table class="{{ $table }}">
            <tr class="bg-blue-50"><th class="p-1">Nom</th><th class="p-1">Œuvres</th><th class="p-1">Ressemble à</th>@if ($canFix)<th class="p-1">Correction</th>@endif</tr>
            @foreach ($create as $key => $new)
                <tr wire:key="create-{{ md5($key) }}">
                    <td class="{{ $cell }} font-semibold">{{ $new['nom_bdfi'] }}</td>
                    <td class="{{ $cell }}">
                        @include('livewire.partials.oeuvres-a-corriger', ['ids' => $titlesOf[$key] ?? []])
                    </td>
                    <td class="{{ $cell }}">
                        @foreach ($lookalikes[$new['nom_bdfi']] ?? [] as $pair)
                            @if ($pair['author_id'])
                                <x-admin.link-ext lien="/filament/authors/{{ $pair['author_id'] }}">{{ $pair['other'] }}</x-admin.link-ext>
                            @else
                                {{ $pair['other'] }}
                            @endif
                        @endforeach
                    </td>
                    @if ($canFix)
                        <td class="{{ $cell }}">
                            <button wire:click="createPerson({{ Js::from((string) $key) }})" wire:loading.attr="disabled"
                                    wire:confirm="Créer la fiche de {{ $new['nom_bdfi'] }} ?" class="bg-gray-500 text-white px-2 rounded">Créer la fiche</button>
                        </td>
                    @endif
                </tr>
            @endforeach
        </table>
        @if ($createTotal > $shown) <div class="text-sm">Les {{ $shown }} premiers seulement.</div> @endif
    @endif

    @if ($unresolvedTotal)
        <div class="mt-6 font-semibold">Noms à préciser : {{ $unresolvedTotal }}</div>
        <div class="text-sm">Plusieurs fiches portent ce nom, ou il n'est pas écrit « NOM Prénom ». À corriger œuvre par œuvre, en choisissant la personne.</div>
        <table class="{{ $table }}">
            @foreach ($unresolved as $name => $ids)
                <tr wire:key="unresolved-{{ md5($name) }}">
                    <td class="{{ $cell }} font-semibold">{{ $name }}</td>
                    <td class="{{ $cell }}">@include('livewire.partials.oeuvres-a-corriger', ['ids' => $ids])</td>
                </tr>
            @endforeach
        </table>
        @if ($unresolvedTotal > $shown) <div class="text-sm">Les {{ $shown }} premiers seulement.</div> @endif
    @endif

    @if ($staleTotal)
        <div class="mt-6 font-semibold">Liaisons qui ne suivent pas le libellé : {{ $staleTotal }}</div>
        <div class="text-sm">
            Le libellé cite une personne qui a une fiche mais n'est pas rattachée, ou une liaison ne correspond plus au libellé.
            La correction suit le libellé et ne crée aucune fiche : si c'est le libellé qui est faux, corriger d'abord l'œuvre.
        </div>
        @if ($canFix)
            <button wire:click="linkExisting" wire:loading.attr="disabled" wire:confirm="Corriger les {{ $staleTotal }} liaison(s) d'après les libellés ?" class="{{ $button }} mt-2">
                Corriger les {{ $staleTotal }} liaison(s)
            </button>
        @endif
        <table class="{{ $table }}">
            <tr class="bg-blue-50"><th class="p-1">Œuvre</th><th class="p-1">Libellé</th><th class="p-1">Personne</th><th class="p-1">Rôle</th><th class="p-1">Correction</th></tr>
            @foreach ($stale as $i => $link)
                @php($author = $authors->get($link['author_id']))
                <tr wire:key="stale-{{ $i }}-{{ $link['title_id'] }}-{{ $link['author_id'] }}">
                    <td class="{{ $cell }}">@include('livewire.partials.oeuvres-a-corriger', ['ids' => [$link['title_id']]])</td>
                    <td class="{{ $cell }}">{{ $titles->get($link['title_id'])?->translators }}</td>
                    <td class="{{ $cell }}">{{ $author ? TranslatorEditor::personLabel($author) : "fiche {$link['author_id']}" }}@if ($author?->deleted_at) <span class="text-red-700">(fiche supprimée)</span>@endif</td>
                    <td class="{{ $cell }}">{{ TranslatorEditor::ROLES[$link['stage']] ?? "Étape {$link['stage']}" }}</td>
                    <td class="{{ $cell }}">{{ $link['add'] ? 'à ajouter' : 'à retirer' }}</td>
                </tr>
            @endforeach
        </table>
        @if ($staleTotal > $shown) <div class="text-sm">Les {{ $shown }} premières seulement ; la correction les traite toutes.</div> @endif
    @endif

    @if ($differencesTotal)
        <div class="mt-6 font-semibold">Fiches auteurs aux compteurs faux : {{ $differencesTotal }}</div>
        @if ($canFix)
            <button wire:click="fixCounters" wire:loading.attr="disabled" wire:confirm="Corriger les compteurs de {{ $differencesTotal }} fiche(s) ?" class="{{ $button }} mt-2">
                Corriger les {{ $differencesTotal }} fiche(s)
            </button>
        @endif
        <table class="{{ $table }}">
            <tr class="bg-blue-50"><th class="p-1">Fiche</th><th class="p-1">Œuvres (enregistré → juste)</th><th class="p-1">Traductions (enregistré → juste)</th><th class="p-1">Auteur</th></tr>
            @foreach ($differences as $d)
                <tr wire:key="diff-{{ $d->id }}">
                    <td class="{{ $cell }}"><x-admin.link-ext lien="/filament/authors/{{ $d->id }}">{{ trim("{$d->first_name} {$d->name}") }}</x-admin.link-ext></td>
                    <td class="{{ $cell }} text-center">{{ $d->titles_count == $d->titles_expected ? $d->titles_count : "{$d->titles_count} → {$d->titles_expected}" }}</td>
                    <td class="{{ $cell }} text-center">{{ $d->translations_count == $d->translations_expected ? $d->translations_count : "{$d->translations_count} → {$d->translations_expected}" }}</td>
                    <td class="{{ $cell }} text-center">{{ ! $d->is_author && $d->titles_expected > 0 ? 'non → oui' : ($d->is_author ? 'oui' : 'non') }}</td>
                </tr>
            @endforeach
        </table>
        @if ($differencesTotal > $shown) <div class="text-sm">Les {{ $shown }} premières seulement ; la correction les traite toutes.</div> @endif
    @endif
</div>
