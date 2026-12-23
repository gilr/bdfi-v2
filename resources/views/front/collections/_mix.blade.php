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
            @if(count($publication->authors) > 0)
                @foreach($publication->authors as $author)
                    @if (!$loop->first)
                        ,
                    @endif
                    <x-front.lien-auteur link='/auteurs/{{ $author->slug }}'>{{ $author->firstNameFirst }}</x-front.lien-auteur>
                @endforeach
            @endif
            - <span class='hidden md:inline text-gray-800'>{{ $publication->type->getLabel() }}</span>
            - <span class='font-semibold'><x-front.lien-ouvrage link='/publications/{{ $publication->slug }}'>{!! $publication->name !!}</x-front.lien-ouvrage></span>
            @if ($publication->cycle)
                <span class='text-base'>
                    @if (isset($publication->titles[0]))
                        @if (count ($publication->titles[0]->cycles) > 0)
                            @if ($publication->cycle == $publication->titles[0]->cycles[0]->name)
                                (<a class='border-b border-dotted border-purple-700 hover:text-purple-700 focus:text-purple-900' href='/series/{{ $publication->titles[0]->cycles[0]->slug }}'>{{ $publication->cycle }}</a> - {{ StrConvCycleNum($publication->cyclenum) }})
                            @else
                                (<a class='border-b border-dotted border-purple-700 hover:text-purple-700 focus:text-purple-900' href='/series/{{ $publication->titles[0]->cycles[0]->slug }}'>{{ $publication->titles[0]->cycles[0]->name }} </a> {{ $publication->cycle }}  {{ $publication->cyclenum }} )
                            @endif
                        @endif
                    @endif
                </span>
            @endif
            ({{ $publication->titles[0]->title_vo != NULL ? $publication->titles[0]->title_vo ." " : ""}}{{ StrDateformat($publication->titles[0]->copyright) }})

            @if (isset($publication->titles[0]))
                @if (($publication->titles[0]->translators) && ($publication->titles[0]->translators != "?"))
                    <span class='font-semibold'>trad. :</span> <x-front.traducteurs :title="$publication->titles[0]" />
                @endif
            @endif

            @php
                $isbnValue = trim((string) $publication->isbn);
                $noIsbn = in_array($isbnValue, ['', '-', '?'], true);
            @endphp
            - <span class='font-semibold'>isbn. :</span>
            @if ($isbnValue === '-')
                n/a
            @elseif ($noIsbn)
                inconnu
            @else
                {{ $publication->isbn }}
            @endif

            <span class='font-semibold'>couv. :</span> {{ normalizeCopyright($publication->cover) }}

            - {{ StrDateYear($publication->approximate_parution) }}

        </div>
    @endforeach
    <div class="flex flex-wrap">
        @foreach ($publications as $publication)
            <x-front.couv-galerie :publication="$publication" :reed="$publication->first_edition_id !== null" />
        @endforeach
    </div>
@endforeach