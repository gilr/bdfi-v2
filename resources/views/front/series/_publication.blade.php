{{-- Une publication d'un texte ($publication, $title), présentée comme dans la bibliographie d'un auteur (front/auteurs/_titre) --}}
<li class='ml-5 md:ml-24'>
    @if (PublicationIsTitleItself($publication, $title))
        {{-- Publication qui ne contient que cette oeuvre : pas de "in <titre>" redondant, le lien porte sur l'édition --}}
        <a class='text-blue-800 text-black border-b border-dotted border-black hover:text-purple-700' href='/publications/{{ $publication->slug }}'>{{ $publication->publisher->name ?? 'éditeur non renseigné' }}{{ count($publication->collections) ? ", " . $publication->collections[0]->name : "" }}{{ $publication->is_hardcover ? " (relié)" : "" }}, {{ StrDateformat($publication->approximate_parution) }}</a>
    @else
        <i>in</i> <a class='text-blue-800 text-black border-b border-dotted border-black hover:text-purple-700' href='/publications/{{ $publication->slug }}'> {!! $publication->name !!}</a>, {{ $publication->publisher->name ?? 'éditeur non renseigné' }}{{ count($publication->collections) ? ", " . $publication->collections[0]->name : "" }}{{ $publication->is_hardcover ? " (relié)" : "" }}, {{ StrDateformat($publication->approximate_parution) }}
    @endif
    @if ($publication->status === App\Enums\PublicationStatus::ANNONCE)
        <span class="font-semibold">(publication annoncée)</span>
    @endif
    @if ($publication->status === App\Enums\PublicationStatus::ABANDONNE)
        <span class="font-semibold">(ouvrage annoncé mais non paru)</span>
    @endif
</li>
