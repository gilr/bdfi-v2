{{-- Même fiche que la zone auteurs, dont la page reste la référence pour les moteurs de recherche --}}
@push('head')
    <link rel="canonical" href="{{ url('/auteurs/' . $results->slug) }}">
@endpush
@include('front.auteurs.fiche')
