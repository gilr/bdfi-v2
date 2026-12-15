<div>
    @if ($error !== '')
        <div class="p-2 mb-2 border border-red-800 bg-red-100 rounded">{{ $error }}</div>
    @endif
    @if ($notice !== '')
        <div class="p-2 mb-2 border border-green-800 bg-green-100 rounded">
            {{ $notice }}
            @if ($titles->isNotEmpty())
                <a class="text-red-700" href="/oeuvres/{{ $titles->first()->slug }}" target="_blank">Voir le texte conservé</a>
            @endif
        </div>
        @foreach ($notes as $note)
            <div class="p-2 mb-2 border border-yellow-600 bg-yellow-100 rounded text-sm">{{ $note }}</div>
        @endforeach
    @endif

    <div class="text-lg font-semibold mb-1">1. Choix du texte à conserver</div>
    @if ($titles->isEmpty())
        <p class="mb-2">Aucun texte choisi : ouvrez ce formulaire depuis le rapport des doublons, ou ajoutez les textes par leur numéro.</p>
        @include('livewire.partials.title-merge-add')
    @else
        <table class="table-auto border-collapse border border-blue-800 w-full text-sm mb-4">
            <thead>
                <tr class="bg-blue-50">
                    <th class="p-1">Conserver</th>
                    <th class="p-1">Texte</th>
                    <th class="p-1">Rattachements</th>
                    <th class="p-1"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($titles as $title)
                    <tr wire:key="t-{{ $title->id }}" class="{{ $title->id === $keptId ? 'bg-green-50' : '' }}">
                        <td class="py-1 px-2 border border-blue-500 text-center">
                            <input type="radio" name="kept" wire:click="keep({{ $title->id }})" @checked($title->id === $keptId) />
                        </td>
                        <td class="py-1 px-2 border border-blue-500">
                            <x-admin.title-summary :title="$title">
                                @if (filled($title->title_vo)) — VO « {{ $title->title_vo }} »@endif
                                @if ($title->parent_id) — variante de #{{ $title->parent_id }} ({{ $title->getRawOriginal('variant_type') }})@endif
                            </x-admin.title-summary>
                        </td>
                        <td class="py-1 px-2 border border-blue-500 text-xs">
                            {{ $title->publications_count }} publication(s), {{ $title->cycles_count }} cycle(s),
                            {{ $awards[$title->id] ?? 0 }} prix, {{ $title->variants_count + $title->episodes_count }} variante(s)
                        </td>
                        <td class="py-1 px-2 border border-blue-500 text-xs">
                            @if ($titles->count() > 1)
                                <button wire:click="remove({{ $title->id }})" class="text-red-700">retirer</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('livewire.partials.title-merge-add')

        @php
            // Champs à arbitrer (valeurs différentes) ou à compléter (valeur absente du texte conservé)
            $rows = collect($values)->filter(fn ($byValue) => count($byValue) > 1
                || ! in_array($keptId, array_merge(...array_values($byValue)), true));
        @endphp
        <div class="text-lg font-semibold mb-1">2. Valeurs à garder</div>
        @if ($rows->isEmpty())
            <p class="mb-4 text-sm">Les textes ont les mêmes informations : rien à choisir.</p>
        @else
            <p class="text-sm mb-1">Seuls les champs qui diffèrent, ou que le texte conservé n'a pas, sont listés. Les autres restent ceux du texte conservé.</p>
            <table class="table-auto border-collapse border border-blue-800 w-full text-sm mb-4">
                @foreach ($rows as $field => $byValue)
                    <tr wire:key="f-{{ $field }}">
                        <td class="py-1 px-2 border border-blue-500 font-semibold align-top" style="white-space: nowrap">{{ $fields[$field] }}</td>
                        <td class="py-1 px-2 border border-blue-500">
                            @foreach ($byValue as $value => $owners)
                                <label class="block">
                                    <input type="radio" wire:model="chosen.{{ $field }}" value="{{ $value }}" />
                                    {{ \Illuminate\Support\Str::limit($value, 200) }}
                                    <span class="text-xs text-gray-500">({{ collect($owners)->map(fn ($id) => "#$id")->implode(', ') }})</span>
                                </label>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif

        <div class="text-lg font-semibold mb-1">3. Fusion</div>
        <p class="text-sm mb-2">
            Les publications (sommaires), auteurs, cycles, prix et variantes des autres textes sont rattachés au texte conservé,
            puis les autres textes sont supprimés (corbeille). Leurs anciennes adresses redirigent vers le texte conservé.
        </p>
        <button wire:click="merge" @disabled(! $canMerge || $titles->count() < 2)
                wire:confirm="Fusionner {{ $titles->count() }} textes dans le texte #{{ $keptId }} ? Les autres seront supprimés."
                class="bg-red-400 font-semibold border border-red-800 rounded px-4 py-2 disabled:opacity-50 disabled:cursor-not-allowed">
            Fusionner dans #{{ $keptId }}
        </button>
        @unless ($canMerge)
            <span class="text-xs text-gray-500">Réservé aux administrateurs.</span>
        @endunless
    @endif

    <div class="mt-4">
        <a href="{{ url('/admin/rapports/doublons-textes') }}" class="inline-block bg-gray-300 border border-blue-800 rounded px-4 py-1">Revenir au rapport</a>
    </div>
</div>
