<x-app-layout>
<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        {{ __('Preferences') }}
    </h2>
</x-slot>

<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">

            <div class="p-6">
                <div class="border border-blue-800 bg-blue-100 rounded-lg p-2 hidden sm:block">
                    Cette page vous permet de sélectionner quelques configurations d'affichage, ainsi que, si souhaité, une fonction d'aide et une gestion de bibliothèque. Pour les informations de compte et la sécurité, il faut se rendre sur la page profil.
                </div>
                <form method="POST" action="/user/preferences" >
                    @csrf
                    <div class="px-2 pt-4 text-lg sm:text-2xl border-b border-blue-800">
                        Format d'affichage des dates en pages du site
                    </div>
                    <ul class="p-2">
                        @foreach (App\Enums\DateFormat::cases() as $format)
                            @php $examples = $format->examples(); @endphp
                            <li>
                                <input type="radio" name="fad" value="{{ $format->value }}" class="bg-blue-200" @checked(Auth::user()->format_date === $format) /> {{ $format->getLabel() }} : <span class='font-semibold'>{{ $format->pattern() }}</span>
                                (<span class='hidden sm:inline'>Exemples : </span>{{ $examples[0] }}<span class='hidden lg:inline'> ; {{ implode(' ; ', array_slice($examples, 1)) }}</span>)
                            </li>
                        @endforeach
                    </ul>

                    <div class="px-2 pt-4 text-lg sm:text-2xl border-b border-blue-800">
                        Nombre d'éléments maximum par page (index, recherche...)
                    </div>
                    @php
                        $tabval = [ 50, 100, 250, 500, 1000, 5000 ];
                    @endphp
                    <div class="p-2">
                        <select name="ipp" class="bg-blue-200">
                            @foreach ($tabval as $val)
                                <option name="ipp" value="{{ $val }}" {{ Auth::user()->items_par_page == $val ? "selected" : "" }}> {{ $val }}</option>
                            @endforeach
                        </select>
                        <div class='hidden sm:block'>
                            Plus le nombre est important, moins vous aurez à utiliser la touche "suivant", mais plus les pages seront chargées.
                        </div>
                    </div>

                    <div class="px-2 pt-4 text-lg sm:text-2xl border-b border-blue-800">
                        Avec ou sans icones
                    </div>
                    <div class="p-2">
                        <span>
                            <input type="checkbox" name="icon" class="rounded-sm" {{ Auth::user()->with_icons ? "checked" : "" }} /> Avec icones (menu, titres de zone) si la case est cochée. Décocher pour les retirer.
                        </span>
                    </div>
                    <div class="px-2 pt-4 text-lg sm:text-2xl border-b border-blue-800">
                        Zone Traducteurs
                    </div>
                    <div class="p-2">
                        <span>
                            <input type="checkbox" name="tra" class="rounded-sm" @checked(Auth::user()->wantsTranslatorsZone()) /> Présence d'une zone dédiée à la traduction dans le menu si la case est cochée.
                        </span>
                    </div>
                    <div class="px-2 pt-4 text-lg sm:text-2xl border-b border-blue-800">
                        Gestion de bibliothèque
                    </div>
                    <div class="p-2">
                        <span>
                            <input type="checkbox" name="bib" class="rounded-sm" {{ Auth::user()->gestion_biblio ? "checked" : "" }} /> Gestion activée  si cochée
                        </span>
                    </div>
                    <div class='hidden sm:block'>
                        @if (!Auth::user()->gestion_biblio)
                            Une fois la gestion activée, vous aurez accès aux menus de gestion sur cette page, ainsi que des affichages complémentaires en zone collections et publications.
                        @else
                            Vous pouvez gérer votre bibliothèque grâce à la page dédiée accessible sur la page d'accueil "Utilisateur" ou via le menu supérieur "Ma bibliothèque".
                        @endif
                    </div>

                    <button class="bg-blue-400 font-semibold border border-blue-800 rounded px-4 py-2 m-2" type="submit">Valider les modifications</button>
                </form>
            </div>
        </div>
    </div>
</div>
</x-app-layout>
