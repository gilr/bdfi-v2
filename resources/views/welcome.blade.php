@extends('front.layout')

@push('styles')
    @include('front.partials.zoom-styles')
@endpush
@push('scripts')
    @include('front.partials.zoom-scripts')
@endpush

@section('content')

    <div class="flex text-4xl pt-2 self-center">
        BDFI
    </div>
    <div class="flex text-xl pb-2 self-center">
        Version BDFI {{ env('VERSION') }} -
        Données <span class="font-bold mx-2">très</span> incomplètes (environ {{ $taux_remplissage }}%)
    </div>
    @if (env('APP_TEST') == "true")
        <div class="font-bold text-red-500 flex text-2xl pb-2 self-center">
            !! Site de test !!
        </div>
    @endif

    <div class='text-base p-4 m-4 bg-sky-100 self-center border border-blue-400 w-11/12 bg-sky-100'>
        <livewire:collapsible-block
            title="{!! $notice['titlev2'] !!}"
            intro="{!! $notice['introv2'] !!}"
            content="{!! $notice['contentv2'] !!}"
        />
    </div>

    <div class='text-base p-4 m-4 self-center border border-orange-400'>
        Le site BDFI (Base de Données Francophone de l'Imaginaire)  est consacré aux parutions et traductions francophones de l'imaginaire (science-fiction, fantastique, horreur, fantasy...). Il présente les bibliographies de plus de 16 000 auteurs, les éditeurs, les collections, les cycles, les principaux prix français et étrangers, ainsi que les évènements littéraires francophones associés à ces domaines de l'imaginaire.
        Visitez également nos forums et n'hésitez pas à participer !
    </div>

    {{-- Annonces et programmes : pas de bloc s'il n'y a rien à y mettre, les autres blocs occupent la ligne --}}
    <div class='grid grid-cols-1 lg:grid-cols-2 {{ $events->isEmpty() ? 'xl:grid-cols-3' : 'xl:grid-cols-4' }} gap-1 text-sm m-4 self-center w-11/12'>
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Anniversaires de naissance le {{ \App\Models\Author::anniversaryDay()->format('d/m') }}</div>
            @foreach($births as $auteur)
                <div>{{ substr($auteur->birth_date, 0, 4) }} :
                    <x-front.lien-auteur link='/auteurs/{{ $auteur->slug }}'>{{ $auteur->first_name }} {{ $auteur->name }}</x-front.lien-auteur>
                    @if (substr($auteur->date_death, 0, 4) !== '0000')
                        (&dagger; {{ substr($auteur->date_death, 0, 4) }})
                    @endif
                </div>
            @endforeach
        </div>
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Dernières publications ajoutées</div>
            @foreach($created as $result)
                <div>
                    <x-front.lien-ouvrage link='/publications/{{ $result->slug }}'>{{ $result->full_name ? Str::limit($result->full_name, 50) : Str::limit($result->name, 50) }}</x-front.lien-ouvrage>
                </div>
            @endforeach
        </div>
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Quelques parutions récentes</div>
            @php
                $images = array();
                foreach ($recents as $result) {
                    $images[] = array('url' => "https://www.bdfi.info/couvs/" . InitialeCouv($result->cover_front) . "/" . $result->cover_front . ".jpg", 'caption' => $result->name, 'book' => $result->slug);
                }
            @endphp
            <livewire:publication-carousel :images="$images" />
        </div>
        @if ($events->isNotEmpty())
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Annonces</div>
            @foreach($events as $result)
                <div>
                    <x-front.lien-texte link='/evenements/{{ $result->event->slug }}'>{{ Str::limit($result->full_name, 50) }}</x-front.lien-texte>
                </div>
            @endforeach
        </div>
        @endif
    </div>

    <div class='grid grid-cols-1 lg:grid-cols-2 {{ $programme->isEmpty() ? 'xl:grid-cols-3' : 'xl:grid-cols-4' }} gap-1 text-sm m-4 self-center w-11/12'>
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Auteurs décédés un {{ \App\Models\Author::anniversaryDay()->day === 1 ? '1er' : \App\Models\Author::anniversaryDay()->day }} {{ \App\Models\Author::anniversaryDay()->translatedFormat('F') }}</div>
            @foreach($deaths as $auteur)
                <div>{{ substr($auteur->birth_date, 0, 4) }}-{{ substr($auteur->date_death, 0, 4) }} :
                    <x-front.lien-auteur link='/auteurs/{{ $auteur->slug }}'>{{ $auteur->first_name }} {{ $auteur->name }}</x-front.lien-auteur>
                </div>
            @endforeach
        </div>
        @if ($programme->isNotEmpty())
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Programmes de parution</div>
            @foreach($programme as $result)
                <div>
                    <x-front.lien-ouvrage link='/publications/{{ $result->slug }}'>{{ $result->full_name ? Str::limit($result->full_name, 50) : Str::limit($result->name, 50) }}</x-front.lien-ouvrage>
                </div>
            @endforeach
        </div>
        @endif
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Dernières publications mises à jour</div>
            @foreach($updated as $result)
                <div>
                    <x-front.lien-ouvrage link='/publications/{{ $result->slug }}'>{{ $result->full_name ? Str::limit($result->full_name, 50) : Str::limit($result->name, 50) }}</x-front.lien-ouvrage>
                </div>
            @endforeach
        </div>
        <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4'>
            <div class='text-center font-bold mb-2'>Discussions actives forum</div>
                @foreach($forum_last_topics as $result)
                    <div>
                        {{-- Forums privés exclus dans HomeController (liste en dur) --}}
                        <x-front.lien-standard link='https://forums.bdfi.net/viewtopic.php?id={{ $result->id }}'>{{ Str::limit($result->subject, 50) }}</x-front.lien-standard>
                    </div>
            @endforeach
        </div>
    </div>

    @if (env('APP_TEST') == "true")
    <div class='text-base bg-sky-100 pt-1 p-5 mx-4 self-center border border-blue-400 text-blue-900 shadow-sm shadow-blue-600 rounded-sm px-1'>
        <div class='p-1'>
            <span class='text-base bg-sky-200 text-red-800 mt-1'>Comptes de test</span> :
            Un membre connecté avec assez de droits peut voir en supplément sur les pages/fiches du site quelques infos internes ainsi que des liens d'accès directs aux fiches.
            N'ont pas accès aux zones d'administration par défaut, les personnes non connectées, le compte <span class="font-bold text-blue-800">user@bdfi.net</span></li> ainsi que les comptes créés via le lien <span class="font-bold text-yellow-800">Inscription</span>. <br />
            Le compte <span class="font-bold text-blue-800">proposant@bdfi.net</span> est un compte contributeur, permettant de proposer l'ajout d'une publication, et le compte <span class="font-bold text-blue-800">visitor@bdfi.net</span> permet de découvrir les pages d'admin sans autorisation de modification des tables.<br />
            Les mots de passe des comptes de test sont donné sur notre forum<br />
        </div>
        <div class='p-1'>
            <span class='text-base bg-sky-200 text-red-800 mt-1'>Nota</span> : Un mode debug peut parfois être activé (si besoin pour analyse complémentaire), mais vous pouvez cliquer sur la petite croix (extrémité droite) de la barre de debug en bas de page pour la réduire.
        </div>
        <div class='p-1 mt-2'>
                Ci-dessous en image, la visualisation des différents domaines et zones du site et la navigation :
        </div>
        <img src="/img/bdfi_navigation.jpg" />
    </div>
    @endif


@endsection
