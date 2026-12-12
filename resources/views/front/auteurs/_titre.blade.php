
    {{-- Solution 1 : On ne traite que les titres de niveau "parent" --}}
    {{-- Pour les noms "références" --}}
    @if ($title->parent_id == 0)
        <div class='ml-2 md:ml-8'>
            <a class='text-green-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/oeuvres/{{ $title->slug }}'>{!! $title->name !!}</a>
            {{ $title->title_vo !== "" ? " (" . StrDateformat($title->copyright) . ", $title->title_vo)" : " (" . StrDateformat($title->copyright) . ")" }}
            {{-- Retrait des date fr, problématique avec variant et trop lourd , {{ StrDateformat($title->copyright_fr) }}, {{ $title->type->getLabel() }} --}}
        <span class='hidden sm:inline italic text-stone-500'>
            @if ($title->is_genre == App\Enums\GenreAppartenance::NON)
                (Hors genres référencés)
            @elseif ($title->is_genre == App\Enums\GenreAppartenance::INCONNU)
                    (Genre à confirmer)
            @endif
        </span>

            @if ((auth()->user() && auth()->user()->hasGuestRole()))
                {!! displayAuthorBiblio (0, $results, $title) !!}
            @endif
            {!! displayAuthorBiblio (1, $results, $title) !!}
{{--
            @forelse($title->authors as $author)
                <a class='text-red-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/auteurs/{{ $author->slug }}'>{{ $author->firstNameFirst }}</a>
            @empty
                <span class='font-semibold text-red-500'> Non crédité ou inconnu</span>
            @endforelse
--}}
        </div>
        <ul class='pub list-disc'>
            @if ($title->is_fullserial)
                <li class='ml-5 md:ml-24'>
                    {{ $title->serial_info }}
                </li>
            @endif
            @foreach ($title->publications as $publication)
                <li class='ml-5 md:ml-24'>
                    @if (PublicationIsTitleItself($publication, $title))
                        {{-- Publication qui ne contient que cette oeuvre : pas de "in <titre>" redondant, le lien porte sur l'édition --}}
                        <a class='text-blue-800 text-black border-b border-dotted border-black hover:text-purple-700' href='/publications/{{ $publication->slug }}'>{{ $publication->publisher->name ?? 'éditeur non renseigné' }}{{ count($publication->collections) ? ", " . $publication->collections[0]->name : "" }}{{ $publication->is_hardcover ? " (relié)" : "" }}, {{ StrDateformat($publication->approximate_parution) }}</a>
                    @else
                    <i>in</i> <a class='text-blue-800 text-black border-b border-dotted border-black hover:text-purple-700' href='/publications/{{ $publication->slug }}'> {!! $publication->name !!}</a>, {{ $publication->publisher->name ?? 'éditeur non renseigné' }} {{ count($publication->collections) ? ", " . $publication->collections[0]->name : "" }} {{ $publication->is_hardcover ? " (relié)" : "" }},  {{ StrDateformat($publication->approximate_parution) }}
                    @endif
                     @if ($publication->status === App\Enums\PublicationStatus::ANNONCE)
                        <span class="font-semibold">(publication annoncée)</span>
                     @endif
                     @if ($publication->status === App\Enums\PublicationStatus::ABANDONNE)
                        <span class="font-semibold">(ouvrage annoncé mais non paru)</span>
                     @endif
                </li>
            @endforeach
        </ul>
        @if(count($title->variants) !== 0)
            @foreach ($title->variants as $variant)
                <div class='ml-5 md:ml-16'>
                    @if($variant->variant_type !== App\Enums\TitleVariantType::TRAD)
                        @if($variant->variant_type === App\Enums\TitleVariantType::TRADTITRE)
                            <i>Retraduit sous</i>
                        @else
                            <i>Sous</i>
                        @endif
                        <a class='text-green-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/oeuvres/{{ $variant->slug }}'>{!! $variant->name !!}</a>, {{ StrDateformat($variant->copyright_fr) }} -
                        @if ((auth()->user() && auth()->user()->hasGuestRole()))
                            {!! displayAuthorBiblio (0, $results, $variant) !!}
                        @endif
                        {!! displayAuthorBiblio (1, $results, $variant) !!}
{{--
                        @forelse($variant->authors as $author)
                            <a class='text-red-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/auteurs/{{ $author->slug }}'>{{ $author->firstNameFirst }}</a>
                        @empty
                            <span class='font-semibold text-red-500'> Non crédité ou inconnu</span>
                        @endforelse
--}}
                    @else
                        <a class='text-greeb-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/oeuvres/{{ $variant->slug }}'>{!! $variant->name !!}</a>, nouvelle traduction, {{ StrDateformat($variant->copyright_fr) }} -
                        @if ((auth()->user() && auth()->user()->hasGuestRole()))
                            {!! displayAuthorBiblio (0, $results, $variant) !!}
                        @endif
                        {!! displayAuthorBiblio (1, $results, $variant) !!}
{{--
                        @forelse($variant->authors as $author)
                            <a class='text-red-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/auteurs/{{ $author->slug }}'>{{ $author->firstNameFirst }}</a>
                        @empty
                            <span class='font-semibold text-red-500'> Non crédité ou inconnu</span>
                        @endforelse
--}}
                    @endif
                </div>
                <ul class='pub list-disc'>
                    @foreach ($variant->publications as $publication)
                        <li class='ml-8 md:ml-24'>
                            @if (PublicationIsTitleItself($publication, $variant))
                                <a class='text-blue-800 text-black border-b border-dotted border-black hover:text-purple-700' href='/publications/{{ $publication->slug }}'>{{ $publication->publisher->name ?? 'éditeur non renseigné' }}{{ count($publication->collections) ? ", " . $publication->collections[0]->name : "" }}{{ $publication->is_hardcover ? " (relié)" : "" }}, {{ StrDateformat($publication->approximate_parution) }}</a>
                            @else
                            <i>in</i> <a class='text-blue-800 text-black border-b border-dotted border-black hover:text-purple-700' href='/publications/{{ $publication->slug }}'> {!! $publication->name !!}</a>, {{ $publication->publisher->name ?? 'éditeur non renseigné' }} {{ count($publication->collections) ? ", " . $publication->collections[0]->name : "" }} {{ $publication->is_hardcover ? " (relié)" : "" }},  {{ StrDateformat($publication->approximate_parution) }}
                            @endif
                            @if ($publication->status == App\Enums\PublicationStatus::ANNONCE)
                                (annoncé)
                            @endif
                            @if ($publication->status == App\Enums\PublicationStatus::ABANDONNE)
                                (prévu mais non paru)
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        @endif
    @endif

{{-- On retire pour l'instant, si pseudonyme on met tous les titres ou leur parent. --}}

{{-- Solution 2 : On traite tous les titres sans gérer les variants --}}
{{-- Pour les noms "non références" --}}
{{--

@if ($type == 'normal')
@else

    <div class='ml-2 md:ml-8'>
        <a class='text-blue-800 border-b border-dotted border-purple-700 hover:text-purple-700 focus:text-purple-900' href='/oeuvres/{{ $title->slug }}'>{!! $title->name !!}</a>
        ({{ StrDateformat($title->copyright) }}{{ $title->title_vo !== "" ? ", $title->title_vo)" : ")" }}, {{ $title->type->getLabel() }}

    </div>
    <ul class="pub list-disc">
         @if ($title->is_fullserial)
             <li class='ml-5 md:ml-16'>
                 {{ $title->serial_info }}
             </li>
         @endif
         @foreach ($title->publications as $publication)
             <li class='ml-5 md:ml-16'>
                 <i>in</i> <a class='text-black border-b border-dotted border-black hover:text-purple-700 focus:text-purple-900' href='/publications/{{ $publication->slug }}'> {!! $publication->name !!}</a>, {{ $publication->publisher->name }} {{ count($publication->collections) ? ", " . $publication->collections[0]->name : "" }} {{ $publication->is_hardcover ? " (relié)" : "" }},  {{ StrDateformat($publication->approximate_parution) }}
             </li>
         @endforeach
    </ul>
@endif
--}}

