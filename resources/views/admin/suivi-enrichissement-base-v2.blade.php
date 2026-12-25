<x-app-layout>
    <!-- Suivi des données V2 : avancement de l'enrichissement de la base, par collection ou par éditeur -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            Suivi des données V2
        </h2>
    </x-slot>

    {{-- Pleine largeur : liste et détail côte à côte --}}
    <div class="pb-6 sm:px-6 lg:px-8">
        <div class="bg-white shadow-xl sm:rounded-lg p-4">
            <livewire:populate-tracking />
        </div>
    </div>
</x-app-layout>
