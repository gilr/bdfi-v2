<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/outils">Outils</a> &rarr;
            Recompter les œuvres et traductions des auteurs
        </h2>
    </x-slot>

    <div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="border border-blue-800 rounded-lg p-1 m-1">
                <div class="hidden sm:block">
                    Chaque fiche auteur garde son nombre d'œuvres et son nombre de traductions (révisions comprises),
                    mis à jour à chaque ajout ou retrait de liaison. Cet outil les recalcule tous et montre les écarts :
                    après une modification directe en base, ou une écriture qui aurait oublié la mise à jour.
                    Une fiche « non auteur » qui a désormais une œuvre redevient auteur.
                    La correction n'écrit que les fiches en écart, sans toucher à leur historique.
                </div>
                <livewire:author-counters-recount />
            </div>
        </div>
    </div>
</x-app-layout>
