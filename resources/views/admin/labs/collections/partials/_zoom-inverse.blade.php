{{-- Labs : styles et script des galeries inversées, en plus des partiels de zoom du site (front.partials.zoom-*) --}}
@push('styles')
    @include('front.partials.zoom-styles')
    <style>
    .cursor-zoom { cursor: zoom-in; }

    /* Icône livre, à la place de la loupe : même emplacement, visible au survol */
    .book-icon {
        position: absolute;
        top: 10px;
        right: -10px;
        background: rgba(160, 160, 160, 0.2);
        padding: 4px;
        border-radius: 50%;
        display: none;
    }
    .book-icon img { height: 20px; transition: filter 0.2s; }
    /* Survol : c'est le livre lui-même qui vire au violet (le fond ne change pas).
       Variante simplement plus foncée : filter: brightness(0.6); */
    .book-icon:hover img { filter: sepia(1) saturate(5) hue-rotate(240deg) brightness(0.6); }
    .image-container:hover .book-icon { display: block; }

    /* Écran tactile (pas de survol) : icône toujours visible */
    @media (hover: none) {
        .book-icon { display: block; }
    }

    /* Lien « Voir la fiche » dans la couverture agrandie */
    .zoomed-link {
        position: fixed;
        bottom: 15px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 1001;
        background: rgba(128, 0, 128, 0.9);
        color: white;
        padding: 6px 16px;
        border-radius: 5px;
        font-weight: 600;
    }
    .zoomed-link:hover { color: violet; }
    </style>
@endpush

@push('scripts')
    @include('front.partials.zoom-scripts')
    <script>
        // Agrandissement d'une couverture, avec un lien vers la page publication (le reste du fond referme)
        function openZoomedCover(imageSrc, url) {
            openZoomedImage(imageSrc);
            const wrapper = document.querySelector(".zoomed-wrapper");
            const link = document.createElement("a");
            link.className = "zoomed-link";
            link.href = url;
            link.textContent = "Voir la fiche";
            link.title = "Aller vers la page publication";
            link.addEventListener("click", (event) => event.stopPropagation());
            wrapper.appendChild(link);
        }
    </script>
@endpush
