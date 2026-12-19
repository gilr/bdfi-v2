{{-- Labs : copie de front.collections._mix, avec les actions de couverture inversées --}}
@include('admin.labs.collections.partials._zoom-inverse')

@foreach ($results->publications->chunk(8) as $publications)
    @foreach ($publications as $publication)
        <div class='ml-2 md:ml-8'>
            @if (isset($suivie) && $suivie)
                @if (auth()->user()->ownsDamagedPublication($publication->id))
                    <span title="Possédé mais abîmé"><x-front.display-icon-pub-damaged /></span>
                @elseif (auth()->user()->ownsPublication($publication->id))
                    <x-front.display-icon-pub-owned />
                @else
                    <span class="inline-block w-6"></span>
                @endif
            @endif
            @if($publication->pivot->number)
                {{ $publication->pivot->number }}.
            @endif
            <x-front.lien-ouvrage link='/publications/{{ $publication->slug }}'>{!! $publication->name !!}</x-front.lien-ouvrage> -
            <span class='hidden md:inline text-gray-800'>{{ $publication->type->getLabel() }}</span>
            @if(count($publication->authors) > 0)
                de
                @foreach($publication->authors as $author)
                    @if (!$loop->first)
                        ,
                    @endif
                    <x-front.lien-auteur link='/auteurs/{{ $author->slug }}'>{{ $author->firstNameFirst }}</x-front.lien-auteur>
                @endforeach
            @endif
            - {{ StrDateYear($publication->approximate_parution) }}
        </div>
    @endforeach
    <div class="flex flex-wrap">
        @foreach ($publications as $publication)
            <x-labs.couv-galerie-inverse :publication="$publication" :reed="$publication->first_edition_id !== null" />
        @endforeach
    </div>
@endforeach