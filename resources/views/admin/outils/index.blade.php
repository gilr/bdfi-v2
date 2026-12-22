<x-app-layout>
    <!-- Page d'accueil administration (jetstream) -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/outils">Outils</a>
        </h2>
    </x-slot>

    <x-admin.discovery-notice :allowed="auth()->user()->hasProponentRole()" />

    <div class="pt-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">

                <div class="p-6">
                    {{-- Imports : visibles de l'invité à l'admin, mais liens actifs pour le sysadmin seul (pour l'instant) --}}
                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Import de publications
                    </div>
                    <div class="p-2">
                        @if (auth()->user()?->hasSysAdminRole())
                            <ul class="list-disc pl-4">
                                <li><x-admin.link lien='outils/import-analyse'>Analyse d'un fichier d'import (COL, CSV, JSON)</x-admin.link></li>
                                <li><x-admin.link lien='outils/import'>Importer un fichier d'import</x-admin.link> (simulation ou import réel)</li>
                            </ul>
                        @else
                            <span class="text-gray-500 italic">Réservé pour l'instant à l'administrateur système.</span>
                            <ul class="list-disc pl-4">
                                <li><span class="text-gray-500 cursor-not-allowed" title="Réservé à l'administrateur système">Analyse d'un fichier d'import (COL, CSV, JSON)</span></li>
                                <li><span class="text-gray-500 cursor-not-allowed" title="Réservé à l'administrateur système">Importer un fichier d'import (simulation ou import réel)</span></li>
                            </ul>
                            @endif
                    </div>
                    <div class="p-2">
                        @if (auth()->user()?->hasAdminRole())
                            <ul class="list-disc pl-4">
                                <li><x-admin.link lien='outils/collection-v2beta'>Basculer une collection en V2 beta</x-admin.link></li>
                                <li><x-admin.link lien='outils/rattacher-traducteurs'>Rattacher les traducteurs aux fiches auteurs</x-admin.link></li>
                                <li><x-admin.link lien='outils/recompter-auteurs'>Recompter les œuvres et traductions des auteurs</x-admin.link></li>
                            </ul>
                        @else
                            <ul class="list-disc pl-4">
                                <li><span class="text-gray-500 cursor-not-allowed" title="Réservé aux administrateurs">Basculer une collection en V2 beta</span></li>
                                <li><span class="text-gray-500 cursor-not-allowed" title="Réservé aux administrateurs">Rattacher les traducteurs aux fiches auteurs</span></li>
                                <li><span class="text-gray-500 cursor-not-allowed" title="Réservé aux administrateurs">Recompter les œuvres et traductions des auteurs</span></li>
                            </ul>
                        @endif
                    </div>
                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Transformation entre formats
                    </div>
                    <div class="p-2">
                        <ul class="list-disc pl-4">
                            <li><x-admin.link lien='outils/conversion-format'>Conversion de format</x-admin.link></li>
                        </ul>
                    </div>
                    <div class="p-2">
                        <ul class="list-disc pl-4">
                            <li><x-admin.link lien='outils/conversion-content'>Conversion sommaire</x-admin.link></li>
                        </ul>
                    </div>
                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Collections
                    </div>
                    <div class="p-2">
                        <ul class="list-disc pl-4">
                            <li><x-admin.link lien='outils/reordonner-collection'>Ré-ordonner une collection</x-admin.link> (recalcule l'ordre des publications d'après leur date de parution)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
