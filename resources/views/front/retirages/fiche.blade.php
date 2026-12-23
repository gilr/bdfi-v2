@push('styles')
    @include('front.partials.zoom-styles')
@endpush
@push('scripts')
    @include('front.partials.zoom-scripts')
@endpush

<div class='grid grid-cols-1 lg:grid-cols-2 gap-0.5 bg-gradient-to-b from-yellow-400 via-pink-500 to-purple-500 mx-2 sm:ml-5 sm:mr-2 md:ml-10 md:mr-4'>

    <div class='bg-gray-100 px-2 sm:pl-5 sm:pr-2 md:pl-10 md:pr-4'>
        <div class='text-base'>
            Publication d'origne : <span class='font-semibold'>
                <x-front.lien-ouvrage link='/publications/{{ $results->publication->slug }}'>{{ $results->publication->name }}</x-front.lien-ouvrage>
            </span>
        </div>
    <div class='text-base'>
        Type : <span>{{ $results->publication->type->getLabel() }}</span>
    </div>
        <div class='text-base'>
            @if ($results->publication->publisher)
                Editeur : <span class='font-semibold'><a class='border-b border-dotted border-purple-700 hover:text-purple-700 focus:text-purple-900' href='/editeurs/{{ $results->publication->publisher->slug }}'>{{ $results->publication->publisher->name }}</a></span>
            @endif
        </div>
        <div class='text-base'>
            Collection : <span class='font-semibold'><a class='border-b border-dotted border-purple-700 hover:text-purple-700 focus:text-purple-900' href='/collections/{{ $results->publication->collections[0]->slug }}'>{{ $results->publication->collections[0]->name }}</a></span>
        </div>

        <div class='text-base'>
            Date de publication du retirage : <span class='font-semibold'>{{ StrDateformat($results->approximate_parution) }}</span>
        </div>
        <div class='text-base'>
            Achevé d'Imprimer du retirage :
            <span class='font-semibold'>
                {{ StrDateformat(StrDLAItoBDFI($results->ai, $results->approximate_parution)) }}
            </span>
        </div>
        <div class='pl-2'>
            @if ($results->is_verified)
                Retirage vérifié
                @if (Illuminate\Support\Str::contains($results->verified_by,";"))
                    <img src='/img/ok.png' class="inline w-5 mb-1" />
                @endif
                <img src='/img/ok.png' class="inline w-5 mb-1" />
                @auth
                    @if (auth()->user()->hasGuestRole())
                        <span class='text-blue-900 bg-sky-200 shadow-sm shadow-blue-600 rounded-sm px-1'> ({{ $results->verified_by }})</span>
                    @endif
                @endauth
            @else
                <img src='/img/error.png' class="inline w-5 mb-1" /> Retirage non vérifié
            @endif
        </div>

        @if ((auth()->user() && auth()->user()->hasGuestRole()) || ($results->information))
            <div class='text-base my-4 p-2 border border-yellow-500 bg-yellow-50'>
                @if ($results->information)
                    {!! $results->information !!}
                @else
                    <span class='italic'>... pas d'informations spécifiques.</span>
                @endif
            </div>
        @endif
    </div>

    <div class='bg-gray-100 px-2 sm:pl-5 sm:pr-2 md:pl-10 md:pr-4'>
        {{-- zone couverture --}}
        @php
            $cover = $results->publication->cover_front;
        @endphp
        @if ($cover)
            @php
                $coverUrl = "https://www.bdfi.info/couvs/" . InitialeCouv($cover) . "/{$cover}.jpg";
            @endphp
            <img style="max-width: min(250px, 100%); max-height:450px" class='p-1 mx-auto hover-shadow cursor-zoom border border-purple-800' src="{{ $coverUrl }}" alt="couverture"
                 title="Couverture {{ $results->publication->name }} - Agrandir la couverture"
                 onclick="openZoomedImage(@js($coverUrl))">
        @endif
    </div>
</div>

<hr class="mx-24 my-2 border-dotted border-purple-800"/>

<div class='grid grid-cols-1 mx-2 sm:ml-5 sm:mr-2 md:ml-10 md:mr-4 px-2 sm:pl-5 sm:pr-2 md:pl-10 md:pr-4'>

    <div class='text-base pt-4'>
    <div class='text-base'>
        DL d'origine : <span class='font-semibold'>{{ StrDateformat($results->publication->dl) }}</span>
    </div>
    <div class='text-base'>
        AI d'origine : <span class='font-semibold'>{{ StrDateformat($results->publication->ai) }}</span>
    </div>
    <div class='text-base'>
        Parution d'origine : <span class='font-semibold'>{{ StrDateformat($results->publication->approximate_parution) }}</span>
    </div>
    </div>

    <div class='text-base pt-4'>
    @if(count($results->publication->reprints) != 0)
        <div class='text-base'>
            <span class='font-semibold'>Liste des retirages connus de la publication :</span>
            @foreach ($results->publication->reprints as $reprint)
                <div class='ml-2 md:ml-8'>
                    @if ($results->id === $reprint->id)
                        (Fiche courante) <i>Retirage {{ StrDateformat($reprint->approximate_parution) }}
                        - AI : {{ StrDateformat(StrDLAItoBDFI($reprint->ai, $reprint->approximate_parution)) }} </i>
                    @else
                        <a class='border-b border-dotted border-purple-700 hover:text-purple-700 focus:text-purple-900' href='/retirages/{{ $reprint->slug }}'>Retirage {{ StrDateformat($reprint->approximate_parution) }}</a>
                        - AI : {{ StrDateformat(StrDLAItoBDFI($reprint->ai, $reprint->approximate_parution)) }}
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    </div>
</div>
