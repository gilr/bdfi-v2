{{-- Description courte d'une modification (RevisionEntry), sans le nom de la fiche : Filament et fiches web --}}
@props(['entry'])
@php $champ = \Illuminate\Support\Str::ucfirst((string) $entry->champ); @endphp
@switch($entry->action)
    @case('creation')
        Création de la fiche
        @break
    @case('suppression')
        Mise en corbeille
        @break
    @case('restauration')
        Restauration (sortie de corbeille)
        @break
    @case('ajout_valeur')
        <span class="font-medium">{{ $champ }}</span> : ajout de « {{ $entry->nouveau }} »
        @break
    @case('effacement')
        <span class="font-medium">{{ $champ }}</span> : retrait de « {{ $entry->ancien }} »
        @break
    @default
        <span class="font-medium">{{ $champ }}</span> : « {{ $entry->ancien }} » → « {{ $entry->nouveau }} »
@endswitch
