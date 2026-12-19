{{--
    Labs : couverture de galerie avec les actions inversées (essai, cf. x-front.couv-galerie) :
    clic sur la couverture -> agrandissement (avec un lien « Voir la fiche » dans l'image agrandie),
    icône livre au survol (toujours visible sur écran tactile) -> page publication.
    Styles et script : admin.labs.collections.partials._zoom-inverse, à pousser par la galerie.

    - publication : modèle Publication ou tableau (slug, name, cover_front)
    - taille      : 'vignette' (par défaut) ou 'medium' (160 px de haut)
    - reed        : nouvelle édition (classe "reed", masquable par la case à cocher des galeries)
    - slot        : contenu éventuel sous la couverture (éditeur, date...)
--}}
@props(['publication', 'taille' => 'vignette', 'reed' => false])

@php
    $cover = $publication['cover_front'];
    $initiale = InitialeCouv($cover);
    $src = $taille === 'medium'
        ? "https://www.bdfi.info/medium/{$initiale}/m_{$cover}.jpg"
        : "https://www.bdfi.info/vignettes/{$initiale}/v_{$cover}.jpg";
    $url = '/publications/' . $publication['slug'];
@endphp

<div class='{{ $reed ? 'reed ' : '' }}m-auto p-2 relative image-container'>
    <div class='m-auto p-1 lg:p-2'>
        <img class='m-auto p-0.5 md:p-1 border border-purple-800 cursor-zoom{{ $taille === 'medium' ? ' h-40' : '' }}' src="{{ $src }}" alt="couv"
             title="Couverture {{ $publication['name'] }} - Agrandir la couverture"
             onclick="openZoomedCover(@js("https://www.bdfi.info/couvs/{$initiale}/{$cover}.jpg"), @js($url))">
    </div>
    <!-- Icône livre : lien vers la page publication -->
    <a class="book-icon" href="{{ $url }}" title="Aller vers la page publication"><img src="/img/livre.png" alt="fiche"></a>
    {{ $slot }}
</div>
