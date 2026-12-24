    <span class='text-sm p-1 bold self-center hidden sm:inline hover:bg-orange-100 border-b hover:border-purple-600'>
        Accès à <b><a class='sm:p-0.5 md:px-0.5' href='/{{ $area }}/pays'>l'index par pays</a></b>
    </span>
    {{-- Lien inutile pour qui a la zone dans son menu (préférence utilisateur) --}}
    @unless (auth()->user()?->wantsTranslatorsZone())
    <span class='text-sm p-1 bold self-center hidden sm:inline hover:bg-orange-100 border-b hover:border-purple-600'>
        Accès à <b><a class='sm:p-0.5 md:px-0.5' href='/traducteurs'>la zone traducteurs</a></b>
    </span>
    @endunless
