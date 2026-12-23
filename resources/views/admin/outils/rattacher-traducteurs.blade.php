<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/outils">Outils</a> &rarr;
            Rattacher les traducteurs aux fiches auteurs
        </h2>
    </x-slot>

    <div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="border border-blue-800 rounded-lg p-1 m-1">
                <div class="hidden sm:block">
                    Relie à leurs traducteurs les œuvres dont le nom des traducteurs a été saisi en texte (formulaires, import).
                    Les personnes choisies dans l'onglet « Traducteurs » d'une œuvre ne sont pas remises en cause.
                    Un nom sans fiche donne une fiche minimale « non auteur », absente des index et de la recherche d'auteurs.
                    Les « ? » restent en texte. L'outil peut être relancé : il ne traite que ce qui a changé.
                    <b>Sauvegarder la base avant la première exécution.</b>
                </div>
                <livewire:translator-link-tool />
            </div>
        </div>
    </div>
</x-app-layout>
