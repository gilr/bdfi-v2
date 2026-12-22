@props(['title'])
{{-- « X et Y, révisée par Z, puis par W », avec un lien vers la fiche de chacun (« ? » : traducteur inconnu) --}}
@forelse (App\Bdfi\Translators\TranslatorCredits::stages($title) as $names)
@if ($loop->index === 1), révisée par @elseif ($loop->index > 1), puis par @endif
<x-front.noms-traducteurs :names="$names" />@empty
<span class='font-semibold'>{{ $title->translators }}</span>
@endforelse
