<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/outils">Outils</a> &rarr;
            Ré-ordonner une collection
        </h2>
    </x-slot>

    <div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="border border-blue-800 rounded-lg p-1 m-1">
                <div class="hidden sm:block">
                    Recalcule l'ordre d'affichage des publications d'une collection (valeurs « ordre » de la table de liaison entre collection et publications), d'après leur numérotation, et la date de parution pour les non numérotés. En l'absence de numéros et en cas de dates identiques, sont utilisés d'abord l'ISBN puis le titre. Le numéro de collection, lui, n'est pas modifié ici.
                </div>
                <livewire:collection-reorder />
            </div>
        </div>
    </div>
</x-app-layout>
