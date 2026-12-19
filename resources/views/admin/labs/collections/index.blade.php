<x-app-layout>
    <!-- Labs : essais de mise en forme de la page collection -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/labs">Labs - essais divers</a> &rarr;
            Pages collection
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">

                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    <p>Essais de mise en forme de la page collection : mêmes données que la page publique, avec l'habillage du site,
                       mais un modèle au choix. Le site public n'est pas modifié.</p>
                    <p>Modèles disponibles : <b>{{ implode(', ', $forms) }}</b>.
                       « actuelle » est la page publique V2 actuelle telle quelle ; chaque autre modèle est un fichier de
                       <code>resources/views/admin/labs/collections/formes/</code> (en ajouter un suffit à le proposer).</p>
                </div>

                <div class="p-2 text-xl">Collections d'essai</div>
                <div class="px-2 mx-4">
                    <ul class="list-disc pl-8">
                        @foreach ($samples as $collection)
                            <li>
                                <x-admin.link lien="/admin/labs/collections/{{ $collection->slug }}">{{ $collection->name }}</x-admin.link>
                                ({{ $collection->publisher?->name }}, {{ $collection->publications_count }} publication(s))
                                @foreach ($forms as $form)
                                    @if ($form !== 'actuelle')
                                        — <x-admin.link lien="/admin/labs/collections/{{ $collection->slug }}?forme={{ $form }}">{{ $form }}</x-admin.link>
                                    @endif
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="p-2 text-xl mt-4">Autre collection</div>
                <form method="GET" action="/admin/labs/collections" class="px-2 flex gap-2 items-center">
                    <input type="text" name="collection" value="{{ $search }}" class="border rounded" size="40"
                           placeholder="slug, n° de fiche ou extrait du nom">
                    <button type="submit" class="bg-gray-300 px-4 py-1 border border-blue-800 rounded">Chercher</button>
                </form>

                @if ($search !== '')
                    @if ($found->isEmpty())
                        <div class="p-2 text-red-700">Aucune collection trouvée pour « {{ $search }} ».</div>
                    @else
                        <ul class="list-disc pl-8 mt-2">
                            @foreach ($found as $collection)
                                <li>
                                    <x-admin.link lien="/admin/labs/collections/{{ $collection->slug }}">{{ $collection->name }}</x-admin.link>
                                    ({{ $collection->publisher?->name }}, {{ $collection->publications_count }} publication(s))
                                </li>
                            @endforeach
                        </ul>
                        @if ($found->count() >= 30)
                            <div class="p-2 text-sm text-gray-600">30 premiers résultats : précisez la recherche.</div>
                        @endif
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
