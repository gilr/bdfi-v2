@php
    $area = '';
    $title = 'lost in space (le retour)';
    $page = '';
@endphp
@extends('front.layout')

@push('styles')
    @include('front.partials.zoom-styles')
@endpush
@push('scripts')
    @include('front.partials.zoom-scripts')
@endpush

@section('content')

    <div class='text-2xl mt-4 self-center sm:px-20 px-2 text-center'>
        <b>Soit vous avez emprunté un chemin non balisé (et nous ne vous en félicitons pas), </b>
    </div>
    <div class='text-2xl mb-4 self-center sm:px-20 px-2 text-center'>
        <b>soit vous avez suivi une de nos routes commerciales, mais un évènement inattendu vous a fait dévier du chemin prévu, traverser un champ d'astéroides, et atterrir en catastrophe en ce lieu perdu.</b>
    </div>

    {{-- Même taille que la couverture d'une fiche ouvrage ; clic pour agrandir (même zoom que les galeries) --}}
    <div class='text-xs mt-8 self-center'>
        <img style="max-width: min(250px, 100%); max-height:450px" class='p-1 mx-auto border border-purple-800 hover-shadow cursor-pointer'
             src="/img/anticipationSOS404.jpg" alt="SOS" title="Agrandir l'image"
             onclick="openZoomedImage('/img/anticipationSOS404.jpg')" />
        <div class='text-center'>
            <x-front.livre-3d front="/img/anticipationSOS404.jpg" back="/img/SOS404back.jpg" spine="/img/SOS404spine.jpg" />
        </div>
    </div>

    <div class='text-xl mt-2 self-center sm:px-20 px-2'>
        Quoi qu'il en soit, vous êtes mal.
    </div>
    <div class='text-xs mt-2 self-center sm:px-20 px-2 mb-4'>
        Et il va bien falloir vous sortir d'ici tout seul...
    </div>

@endsection
