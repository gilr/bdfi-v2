@foreach ($results->publications as $publication)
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
                {{--
                @if ($author->pivot->role != App\Enums\AuthorPublicationRole::AUTHOR)
                    <span class='hidden xl:inline'>({{ $author->pivot->role->getLabel() }})</span>
                @endif
                --}}
            @endforeach
        @endif
         - {{ StrDateYear($publication->approximate_parution) }}
        <span class='hidden sm:inline italic text-stone-500'>
            @if ($publication->is_genre == App\Enums\GenreAppartenance::NON)
                (Hors genres référencés)
            @elseif ($publication->is_genre == App\Enums\GenreAppartenance::INCONNU)
                (Genre à confirmer)
            @endif
        </span>
    </div>
@endforeach