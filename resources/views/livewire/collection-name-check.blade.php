<div>
    <div class="flex flex-wrap items-center gap-2 mb-1">
        <label for="name" class="w-32 font-semibold">Nom *</label>
        <input type="text" id="name" name="name" wire:model.live.debounce.400ms="value" required maxlength="128"
               placeholder="Nom de la collection" class="w-full border rounded bg-yellow-100 max-w-xl">
        <span class="text-xs text-gray-500">Nom complet, par exemple « La Loupe » ; pour une sous-collection, l'intégrer : « La Loupe, série épouvante »</span>
    </div>

    @if (count($similar) > 0)
        <div class="text-sm bg-yellow-100 border border-yellow-600 rounded p-1 mt-1 mb-1 max-w-3xl">
            <span class="font-semibold">
                {{ count($similar) === 1 ? 'Collection de nom similaire' : 'Collections de nom similaire' }}
                {{ $publisherId !== null ? 'chez cet éditeur' : 'sans éditeur' }} :
            </span>
            <ul class="list-disc pl-6">
                @foreach ($similar as $c)
                    <li wire:key="sim-{{ $c['id'] }}">
                        <span class="{{ $c['exact'] ? 'font-bold' : '' }}">{{ $c['name'] }}</span>
                        <span class="text-xs text-gray-500">(#{{ $c['id'] }}{{ $c['year'] !== '' && $c['year'] !== '0' ? ', créée en ' . $c['year'] : '' }})</span>
                        @if ($c['slug'])
                            <x-front.lien-standard link="/collections/{{ $c['slug'] }}">voir</x-front.lien-standard>
                        @endif
                        @if (auth()->user()?->hasGuestRole())
                            — <a class="text-red-700" href="/filament/collections/{{ $c['id'] }}" target="_blank">fiche</a>
                        @endif
                        @if ($c['exact']) <span class="text-xs bg-red-100 px-1">même nom</span> @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Confirmation : seulement si une collection de MÊME NOM existe chez le même éditeur (ou sans éditeur) --}}
    @if ($exact)
        <div class="flex flex-wrap items-center gap-2 mb-1 p-1 bg-yellow-100 rounded">
            <label for="homonym" class="w-32 font-semibold">Homonyme</label>
            <input type="checkbox" class="rounded-sm" id="homonym" name="homonym" value="1" wire:model="homonym">
            <span class="text-sm">Créer quand même : il s'agit d'une autre collection portant le même nom {{ $publisherId !== null ? 'chez ce même éditeur' : 'sans éditeur' }}</span>
        </div>
    @endif
</div>
