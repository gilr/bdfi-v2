<div class="px-2 sm:p-4 bg-white border-b border-gray-200">
    <div>
        <x-application-logo />
    </div>

    <div class="mt-4">
        @if (auth()->user()->hasGuestRole())
            Cette zone propose des formulaires de création rapide et des rapports, permet le backup des tables au format CSV brut, et offre l'accès à la gestion fine des tables au travers des menus "Filament".
        @else
            Cette espace contributeur vous permet de proposer l'ajout d'ouvrages non encore référencés, qui seront ensuite vérifiés et validés par l'équipe BDFI, de vérifier rapidement l'existence d'un auteur, d'un éditeur, d'une collection, d'un ouvrage ou d'un texte, et de consulter les rapports offert par l'administration.
        @endif
        Passez par le menu ou via les quelques raccourcis ci-dessous.
    </div>
</div>

<x-admin.critical-counters />

<div class="bg-gray-200 bg-opacity-25 grid grid-cols-1 md:grid-cols-2">
    <div class="p-6 border-t border-gray-200 md:border-l">
        <div class="flex items-center">
            <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" class="w-8 h-8 text-gray-400"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            @if (auth()->user()->hasGuestRole())
            <div class="ml-4 text-lg text-gray-600 leading-7 font-semibold"><a href="admin/formulaires">Formulaires rapides</a></div>
            @else
            <div class="ml-4 text-lg text-gray-600 leading-7 font-semibold"><a href="admin/formulaires">Propositions</a></div>
            @endif
        </div>

        <div class="ml-12 text-sm">
            @if (auth()->user()->hasGuestRole())
                Ajout <a class="text-indigo-500 font-semibold" href="admin/formulaires/ajout-auteur">auteur</a>, <a class="text-indigo-500 font-semibold" href="admin/formulaires/ajout-publication">ouvrage paru</a>, <a class="text-indigo-500 font-semibold" href="admin/formulaires/programme-parution">ouvrage à paraître</a>, <a class="text-indigo-500 font-semibold" href="admin/formulaires/ajout-editeur">éditeur</a>.
            @endif

            @if (auth()->user()->isProponent() || auth()->user()->isGuest())
                Proposition de référencement : <a class="text-indigo-500 font-semibold" href="admin/formulaires/proposer-publication">proposer l'ajout d'une publication</a>, voir <a class="text-indigo-500 font-semibold" href="admin/formulaires/mes-propositions">l'état de mes propositions</a>
            @endif
        </div>
    </div>

    <div class="p-6">
        <div class="flex items-center">
            <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" class="w-8 h-8 text-gray-400"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
            <div class="ml-4 text-lg text-gray-600 leading-7 font-semibold"><a href="admin/rapports">Rapports</a></div>
        </div>

        <div class="ml-12 text-sm">
            <a class="text-indigo-500 font-semibold" href="admin/rapports/dates-bizarres">Dates erronées</a>,
            <a class="text-indigo-500 font-semibold" href="admin/rapports/manque-date-naissance">Naissances inconnues mais décès connus</a>,
            <a class="text-indigo-500 font-semibold" href="admin/rapports/etat-biographies-0">Biographies à l'état "vide"</a>,
            <a class="text-indigo-500 font-semibold" href="admin/rapports/anniversaires-fb-semaine">Anniversaires de la semaine</a>
            ...
        </div>
    </div>

    <div class="p-6 border-t border-gray-200 md:border-t-0 md:border-l">
        <div class="flex items-center">
            <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" class="w-8 h-8 text-gray-400"><path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            <div class="ml-4 text-lg text-gray-600 leading-7 font-semibold">
                @if (auth()->user()->hasProponentRole())
                    <a href="/admin/suivi-enrichissement-base-v2">Suivi des données V2</a>
                    @if ($pending = App\Models\PopulateItem::pendingCountFor(auth()->user()))
                        <div class="text-sm font-normal"><a class="text-red-700" href="/admin/suivi-enrichissement-base-v2?statut=tous&action={{ auth()->id() }}">Action en attente pour vous : {{ $pending }}</a></div>
                    @endif
                @else
                    <span class="text-gray-400 cursor-not-allowed" title="Réservé aux contributeurs">Suivi des données V2</span>
                @endif
            </div>
        </div>
    </div>

    <div class="p-6 border-t border-gray-200 md:border-t-0 md:border-l">
        <div class="flex items-center">
            <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" class="w-8 h-8 text-gray-400"><path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            <div class="ml-4 text-lg text-gray-600 leading-7 font-semibold">
                @if (auth()->user()->hasProponentRole())
                    <a href="/admin/historique-base">Historique de la base</a>
                @else
                    <span class="text-gray-400 cursor-not-allowed" title="Réservé aux contributeurs">Historique de la base</span>
                @endif
            </div>
        </div>
    </div>

    @if (auth()->user()->hasGuestRole())
    {{-- Gestion des tables et backup : pas pour les contributeurs --}}
    <div class="p-6 border-t border-gray-200">
        <div class="flex items-center">
            <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" class="w-8 h-8 text-gray-400"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            <div class="ml-4 text-lg text-gray-600 leading-7 font-semibold"><a href="filament">Gestion des tables</a></div>
        </div>

        <div class="ml-12">
            <div class="mt-2 text-sm text-gray-500">
                Accès à la gestion fine des tables filament. Cliquer sur "Accès aux tables" ci-dessus pour l'accès au deshboard général.
            </div>
            <a href="filament/authors">
                <div class="mt-2 flex items-center text-sm font-semibold text-indigo-700">
                    Accès direct à la liste des auteurs
                    <div class="ml-1 text-indigo-500">
                        <svg viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4"><path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="p-6 border-t border-gray-200 md:border-t-0 md:border-l">
        <div class="flex items-center">
            <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" class="w-8 h-8 text-gray-400"><path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            <div class="ml-4 text-lg text-gray-600 leading-7 font-semibold">
                @if (auth()->user()->hasMemberRole())
                    <a href="/admin/telechargements">Backup de tables</a>
                @else
                    <span class="text-gray-400 cursor-not-allowed" title="Réservé aux membres">Backup de tables</span>
                @endif
            </div>
        </div>

        <div class="ml-12">
            <div class="mt-2 text-sm text-gray-500">
                Cliquez sur le titre ci-dessus pour obtenir la liste des "photos" possibles de chaque table principale de la base, au format CSV.
            </div>
        </div>
    </div>

    @endif

</div>
