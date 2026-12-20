<x-app-layout>
    <!-- Historique de la base : toutes les modifications, paginées (version complète de l'historique de la page /site) -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            Historique de la base
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">

                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    <p>Toutes les modifications effectuées sur la base, des plus récentes aux plus anciennes.</p>
                    @unless ($isMember)
                        <p>Les informations de travail (notes internes) et les auteurs des modifications sont réservés aux membres.</p>
                    @endunless
                </div>

                <form method="GET" action="/admin/historique-base" class="py-3 flex flex-wrap items-center gap-2">
                    <label for="type">Type de fiche :</label>
                    <select id="type" name="type" class="border border-gray-400 rounded py-1 pr-8 text-sm" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($types as $class => $label)
                            <option value="{{ $class }}" @selected($type === $class)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="border border-gray-400 rounded px-2 py-1 text-sm">Filtrer</button></noscript>
                    <span class="text-sm text-gray-600">{{ $revisions->total() }} modification(s)</span>
                </form>

                <div class="pb-2">{{ $revisions->links() }}</div>

                <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                    <thead>
                        <tr class="bg-blue-50">
                            <th class="p-1 text-left">Date</th>
                            @if ($isMember)
                                <th class="p-1 text-left">Par</th>
                            @endif
                            <th class="p-1 text-left">Modification</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr class="border-b border-blue-200 hover:bg-yellow-50">
                                <td class="p-1 whitespace-nowrap align-top">{{ $entry->date?->format('d/m/Y H:i') }}</td>
                                @if ($isMember)
                                    <td class="p-1 whitespace-nowrap align-top">{{ $entry->userId ? ($users[$entry->userId] ?? '#' . $entry->userId) : '-' }}</td>
                                @endif
                                <td class="p-1">{{ $entry->html }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isMember ? 3 : 2 }}" class="p-2 italic">Aucune modification.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="pt-2">{{ $revisions->links() }}</div>

            </div>
        </div>
    </div>
</x-app-layout>
