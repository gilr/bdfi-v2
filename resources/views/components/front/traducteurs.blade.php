@props(['title'])
{{-- « X et Y, révisée par Z, puis par W », avec un lien vers la fiche de chacun (« ? » : traducteur inconnu) --}}
@forelse (App\Bdfi\Translators\TranslatorCredits::stages($title) as $names)
@if ($loop->index === 1), révisée par @elseif ($loop->index > 1), puis par @endif
@foreach ($names as $name){{ $loop->first ? '' : ($loop->last ? ' et ' : ', ') }}@if ($name['slug'])<x-front.lien-auteur link="/auteurs/{{ $name['slug'] }}">{{ $name['name'] }}</x-front.lien-auteur>@else<span class='font-semibold'>{{ $name['name'] }}</span>@endif
@endforeach
@empty
<span class='font-semibold'>{{ $title->translators }}</span>
@endforelse
