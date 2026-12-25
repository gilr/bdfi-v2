{{--
    Champ d'une ligne du suivi des données V2 : valeur seule ou, pour un administrateur, champ enregistré dès qu'il change.
    type : 'select' (avec options : valeur => libellé, et colors : valeur => couleur de fond), 'year' ou 'text'
--}}
@props(['item', 'name', 'label', 'type' => 'select', 'options' => [], 'colors' => [], 'edit' => false])
@php
    $value = $item->{$name};
    $raw = match (true) {
        $value instanceof \BackedEnum => (string) $value->value,
        is_bool($value) => $value ? '1' : '0',
        default => (string) $value,
    };
    $id = 'populate-' . $name;
    $color = $colors[$raw] ?? null;
@endphp
<div {{ $attributes }} wire:key="{{ $name }}-{{ $item->id }}">
    @if ($edit)
        <label for="{{ $id }}" class="populate-label text-gray-600">{{ $label }}</label>
        @if ($type === 'select')
            <select id="{{ $id }}" wire:change="setField('{{ $name }}', $event.target.value)" class="border border-gray-400 rounded populate-input text-sm w-full" @style(["background-color: $color" => $color])>
                <option value="" style="background-color: white" @selected($raw === '')>–</option>
                @foreach ($options as $key => $text)
                    <option value="{{ $key }}" style="background-color: {{ $colors[$key] ?? 'white' }}" @selected($raw === (string) $key)>{{ $text }}</option>
                @endforeach
            </select>
        @elseif ($type === 'year')
            <input id="{{ $id }}" type="text" inputmode="numeric" maxlength="4" value="{{ $raw }}" wire:change="setField('{{ $name }}', $event.target.value)" class="border border-gray-400 rounded populate-input text-sm w-full">
        @else
            {{-- Une seule ligne ; le champ s'agrandit quand on y entre --}}
            <textarea id="{{ $id }}" rows="1" title="{{ $raw }}" x-data x-on:focus="$el.style.height = ($el.scrollHeight + 2) + 'px'" x-on:blur="$el.style.height = ''; $el.scrollTop = 0" wire:change="setField('{{ $name }}', $event.target.value)" class="border border-gray-400 rounded populate-input text-sm w-full">{{ $raw }}</textarea>
        @endif
        @error($name) <div class="text-xs text-red-700">{{ $message }}</div> @enderror
    @else
        <div class="populate-label text-gray-600">{{ $label }}</div>
        <div class="populate-text populate-value" @style(["background-color: $color" => $color])>{{ $raw === '' ? '–' : ($options[$raw] ?? $raw) }}</div>
    @endif
</div>
