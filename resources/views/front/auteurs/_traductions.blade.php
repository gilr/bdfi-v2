{{-- Œuvres traduites ou révisées, classées comme la bibliographie --}}
@php
    $groups = [
        'Romans et courts romans' => $traductions->Novels(),
        'Recueils et anthologies' => $traductions->Collections(),
        'Fictions courtes' => $traductions->Shorts(),
        'Textes non fictions' => $traductions->NonFictions(),
    ];
    // Tout le reste, y compris les types absents des groupes de la bibliographie (éléments de fix-up...)
    $listed = collect($groups)->flatMap(fn ($titles) => $titles->modelKeys());
    $groups['Autres'] = $traductions->whereNotIn('id', $listed);
@endphp

<div class='text-base'>
    @foreach ($groups as $label => $titles)
        @continue ($titles->isEmpty())
        <span class='font-semibold'>{{ $label }} :</span>
        @foreach ($titles as $title)
            @php($role = App\Bdfi\Translators\TranslatorCredits::role($title, $traducteurIds))
            <div class='ml-2 md:ml-8'>
                <x-front.lien-texte link='/oeuvres/{{ $title->slug }}'>{!! $title->name !!}</x-front.lien-texte>
                ({{ StrDateformat($title->copyright) }}{{ filled($title->title_vo) ? ", $title->title_vo" : '' }})
                @foreach ($title->authors as $author){{ $loop->first ? '- ' : ', ' }}<x-front.lien-auteur link='/auteurs/{{ $author->slug }}'>{{ $author->firstNameFirst }}</x-front.lien-auteur>@endforeach

                @if ($role['revision'])
                    @if ($role['original'])
                        <span class='italic'>- révision de la traduction {{ preg_match('/^[aeiouàâäéèêëîïôöùûüœ]/iu', $role['original'][0]['name']) ? "d'" : 'de ' }}</span><x-front.noms-traducteurs :names="$role['original']" :zone="$area" />
                    @else
                        <span class='italic'>- révision d'une traduction non créditée</span>
                    @endif
                @endif
                @if ($role['with'])
                    <span class='italic'>- avec</span> <x-front.noms-traducteurs :names="$role['with']" :zone="$area" />
                @endif
                @if ($role['as'] !== '' && $role['as'] !== $results->firstNameFirst)
                    <span class='italic'>- sous le nom {{ $role['as'] }}</span>
                @endif
            </div>
        @endforeach
    @endforeach
</div>
