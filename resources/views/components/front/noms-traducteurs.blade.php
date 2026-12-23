@props(['names', 'zone' => 'auteurs'])
{{-- « X, Y et Z », avec un lien vers la fiche de chacun ; names : une étape de TranslatorCredits --}}
@foreach ($names as $name){{ $loop->first ? '' : ($loop->last ? ' et ' : ', ') }}@if ($name['slug'])<x-front.lien-auteur link="/{{ $zone }}/{{ $name['slug'] }}">{{ $name['name'] }}</x-front.lien-auteur>@else<span class='font-semibold'>{{ $name['name'] }}</span>@endif
@endforeach
