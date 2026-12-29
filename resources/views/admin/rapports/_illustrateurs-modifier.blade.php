{{-- Bouton appliquant une correction du rapport : $choice (value, ids, token), $label, $replaced (écritures remplacées, facultatif) --}}
@php
    $question = isset($replaced)
        ? 'Remplacer « ' . implode(' » et « ', $replaced) . ' » par « ' . $choice['value'] . ' »'
        : 'Écrire « ' . $choice['value'] . ' »';
@endphp
<form method="POST" action="/admin/rapports/illustrateurs-ecritures/corriger" class="inline"
      onsubmit="return confirm({{ Js::from($question . ' dans ' . count($choice['ids']) . ' publication(s) ?') }})">
    @csrf
    <input type="hidden" name="correction" value="{{ $choice['token'] }}" />
    <button type="submit" @disabled(! auth()->user()->hasMemberRole())
            class="bg-red-100 border border-red-800 rounded px-2 disabled:opacity-50 disabled:cursor-not-allowed">{{ $label }}</button>
</form>
