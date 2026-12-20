<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/outils">Outils</a> &rarr;
            Basculer une collection en V2 beta
        </h2>
    </x-slot>

    <div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="border border-blue-800 rounded-lg p-1 m-1">
                <div class="hidden sm:block">
                    Marque une collection comme « v2 beta » (colonne « is_in_v2beta ») : bascule progressive des
                    collections vers la nouvelle version du site. Aucun retour en arrière depuis cet outil.
                </div>
                <livewire:collection-v2-beta />
            </div>
        </div>
    </div>
</x-app-layout>
