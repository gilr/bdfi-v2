<x-app-layout>
    <!-- Page d'accueil administration (jetstream) -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports et analyses</a>
        </h2>
    </x-slot>

    <div class="pt-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                <div class="p-6">
                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Rapports critiques (ayant un raccourci en page d'accueil)
                    </div>
                    <div class="p-2">
                        <ul class="list-disc pl-4">
                            <li><x-admin.link lien='rapports/publications-sans-contenu'>Publications sans contenu</x-admin.link> (aucun texte au sommaire : le contenu principal est indispensable, sauf pour les ouvrages annoncés, listés à part)</li>
                            <li><x-admin.link lien='rapports/erreurs-variantes'>Erreurs sur les variantes de textes</x-admin.link> (rattachements incohérents)</li>
                            <li><x-admin.link lien='rapports/publications-dates-textes'>Dates de textes incohérentes avec leurs publications</x-admin.link> (1ère parution française ou copyright postérieurs à une publication qui contient le texte)</li>
                            <li><x-admin.link lien='rapports/dates-bizarres'>Dates de naissance ou décès erronées</x-admin.link></li>
                            <li><x-admin.link lien='rapports/publications-types-contenus'>Type de publication et contenu incohérents</x-admin.link> (texte de niveau 0 incompatible avec le type ; cas « à examiner » en second tableau)</li>
                        </ul>
                    </div>

                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Autres rapports concernant les publications et textes
                    </div>
                    <div class="p-2">
                        @if (auth()->user()->hasGuestRole())
                            <div class="p-2">
                                Un lien vers un formulaire d'analyse est proposé, afin d'apporter les corrections nécessaires.
                            </div>
                        @endif
                        <ul class="list-disc pl-4">
                            @if (auth()->user()->hasGuestRole())
                                <li><x-admin.link lien='rapports/collections-mal-ordonnees'>Collections mal ordonnées</x-admin.link> (ordres à 0 ou en double entre publications d'une même collection)</li>
                            @endif
                            <li><x-admin.link lien='rapports/collections-annees'>Collections aux années incohérentes</x-admin.link> (création après la première publication rattachée, ou fin avant la dernière)</li>
                            <li><x-admin.link lien='rapports/doublons-textes'>Doublons de textes</x-admin.link> (non critique : textes saisis plusieurs fois, certains ou probables, à fusionner)</li>
                            <li><x-admin.link lien='rapports/variantes-manquantes'>Variantes de textes potentiellement manquantes</x-admin.link> (non critique : même œuvre, d'un même auteur ou de ses signatures, mais titre, signature ou traduction différents)</li>
                            <li><x-admin.link lien='rapports/traducteurs-controle'>Contrôle des traducteurs</x-admin.link> (traducteurs non rattachés à une fiche, compteurs d'œuvres et de traductions faux, avec leur correction)</li>
                            <li><x-admin.link lien='rapports/illustrateurs-ecritures'>Écritures des illustrateurs</x-admin.link> (noms inversés, textes abîmés, séparateurs, écritures différentes d'un même nom)</li>
                        </ul>
                    </div>

                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Autres rapports concernant les auteurs
                    </div>
                    <div class="p-2">
                        <ul class="list-disc pl-4">
                            <li><x-admin.link lien='rapports/dates-circa'>Dates de naissance ou décès "circa"</x-admin.link></li>
                            <li><x-admin.link lien='rapports/manque-date-naissance'>Dates de naissance inconnues</x-admin.link> (mais décès connu)</li>
                            <li><x-admin.link lien='rapports/manque-date-deces'>Dates de décès inconnues</x-admin.link> (et naissance connue)</li>
                            <li><x-admin.link lien='rapports/manque-nationalite'>Nationalités manquantes</x-admin.link></li>
                            <li><x-admin.link lien='rapports/erreur-nationalite'>Nationalités erronées</x-admin.link></li>
                            <li>Bios <x-admin.link lien='rapports/etat-biographies-0'>"vides"</x-admin.link> et
                            <x-admin.link lien='rapports/etat-biographies-1'>"en ébauche"</x-admin.link></li>
                            <li>Et bios en état <x-admin.link lien='rapports/etat-biographies-2'>"moyen"</x-admin.link>,
                            <x-admin.link lien='rapports/etat-biographies-3'>"acceptable"</x-admin.link> ou
                            <x-admin.link lien='rapports/etat-biographies-5'>"validées"</x-admin.link></li>
                            <li>Bios <x-admin.link lien='rapports/etat-biographies-4'>"à valider"</x-admin.link> et
                            <x-admin.link lien='rapports/etat-biographies-9'>"à revoir"</x-admin.link></li>
                            <li>(Fiches manquantes en base : non porté - pas forcément indispensable puisque inutile à terme)</li>
                        </ul>
                    </div>
                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Rapports concernant les prix.
                    </div>
                    <div class="p-2">
                        <ul class="list-disc pl-4">
                        @if (auth()->user()->hasGuestRole())
                            <div class="p-2">
                                Un lien vers un formulaire d'ajout est proposé.
                            </div>
                        @endif
                            <li><x-admin.link lien='rapports/prix-{{ date("Y") - 3 }}'>Manquants avant {{ date("Y") - 3 }} (ou prix arrété non indiqué)</x-admin.link></li>
                            <li><x-admin.link lien='rapports/prix-{{ date("Y") - 2 }}'>Manquants en {{ date("Y") - 2 }} ou avant</x-admin.link></li>
                            <li><x-admin.link lien='rapports/prix-{{ date("Y") - 1 }}'>Manquants en {{ date("Y") - 1 }} ou avant</x-admin.link></li>
                            <li><x-admin.link lien='rapports/prix-{{ date("Y") }}'>Manquants en {{ date("Y") }} ou avant</x-admin.link></li>
                        </ul>
                    </div>
                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Rapports concernant les évènements.
                    </div>
                    <div class="p-2">
                        @if (auth()->user()->hasGuestRole())
                            <div class="p-2">
                                 Un bouton de "cloture" ou un lien vers le formulaire d'ajout d'une nouvelle occurence sont proposés.
                            </div>
                        @endif
                        <ul class="list-disc pl-4">
                            <li><x-admin.link lien='rapports/evenements-a-completer'>Occurrences d'évènements à ajouter</x-admin.link> (dernière occurrence ancienne : nouvelle à saisir, ou évènement à clore)</li>
                        </ul>
                    </div>
                    <div class="p-2 text-2xl border-b border-yellow-800">
                        Les anniversaires d'auteurs
                    </div>
                    <div class="p-2">
                        <ul class="list-disc pl-4">
                            <li><x-admin.link lien='rapports/anniversaires-fb-jour'>Anniversaires du jour</x-admin.link></li>
                            <li><x-admin.link lien='rapports/anniversaires-fb-semaine'>Anniversaires  de la semaine</x-admin.link></li>
                            <li><x-admin.link lien='rapports/anniversaires-fb-mois'>Anniversaires du mois</x-admin.link></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
