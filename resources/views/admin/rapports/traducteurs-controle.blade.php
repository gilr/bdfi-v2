<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Contrôle des traducteurs
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2 my-2 text-sm">
                Compare le libellé des traducteurs de chaque œuvre aux personnes qui lui sont rattachées, et vérifie les nombres d'œuvres et de
                traductions des fiches auteurs. Les « ? » (traducteur inconnu) sont normaux et ne sont pas signalés.
            </div>
            <livewire:translator-control-report />
        </div>
    </div>
</x-app-layout>
