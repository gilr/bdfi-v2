@push('styles')
    @include('front.partials.zoom-styles')
@endpush
@push('scripts')
    @include('front.partials.zoom-scripts')
@endpush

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
            @if ($publication->first_edition_id === NULL)
                <div class='m-auto p-2 relative image-container'>
            @else
                <div class='reed m-auto p-2 relative image-container'>
            @endif
            <a class='m-auto p-1 lg:p-2' href='/publications/{{ $publication->slug }}'>
                <img class='m-auto p-0.5 md:p-1 border border-purple-800' src="https://www.bdfi.info/vignettes/{{ InitialeCouv($publication->cover_front) }}/v_{{ $publication->cover_front }}.jpg" alt="couv" title="Couverture {{ $publication->name }} - Aller vers la page ouvrage">
            </a>
            <!-- Icône loupe -->
            <div class="zoom-icon" title="Agrandir la couverture" onclick="openZoomedImage('https://www.bdfi.info/couvs/{{ InitialeCouv($publication->cover_front) }}/{{ $publication->cover_front }}.jpg')">🔍</div>
            </div>
        @endforeach
    </div>
@endforeach