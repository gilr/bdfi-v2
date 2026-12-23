{{-- Titre d'un bloc de fiche affichée sans onglets : aspect léger d'onglet, prolongé d'un trait jusqu'au bord droit --}}
@once
    @push('styles')
        <style>
            .titre-bloc { display: flex; align-items: flex-end; margin: 1rem 0 0.5rem; }
            .titre-bloc::before, .titre-bloc::after { content: ""; border-bottom: 1px solid #ccc; }
            .titre-bloc::before { width: 12px; }
            .titre-bloc::after { flex: 1; }
            .titre-bloc span {
                border: 1px solid #999;
                border-bottom: 0;
                border-radius: 4px 4px 0 0;
                background-color: rgb(243 232 255);
                padding: 2px 12px;
                font-weight: 600;
            }
        </style>
    @endpush
@endonce
<h2 class='titre-bloc text-base'><span>{{ $slot }}</span></h2>
