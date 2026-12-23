{{--
    Choix des traducteurs d'un texte (App\Livewire\Concerns\PicksTranslators).
    $labelWidth : largeur du libellé, comme les autres champs du formulaire.
    $inputName  : dans un formulaire classique (non Livewire), nom des champs envoyés ; absent sinon.
--}}
@php
    use App\Bdfi\Translators\TranslatorEditor;
    $inputName = $inputName ?? null;
    $translatorProblem = TranslatorEditor::problem($translatorEntries);
@endphp
<div class="flex flex-wrap items-start gap-2 mb-1">
    <span class="{{ $labelWidth ?? 'w-32 font-semibold' }}">Traducteur(s)</span>
    <div class="flex-1">
        @foreach ($translatorEntries as $i => $entry)
            <div class="flex flex-wrap items-center gap-2 mb-1" wire:key="tr-{{ $i }}-{{ $entry['author_id'] ?? md5((string) $entry['text']) }}-{{ $entry['stage'] }}">
                <span class="bg-yellow-100 border rounded px-2 py-1 text-sm">{{ $entry['label'] }}</span>
                <select wire:model.live="translatorEntries.{{ $i }}.stage" aria-label="Rôle de {{ $entry['label'] }}" class="w-40 border rounded bg-yellow-100 text-sm">
                    @foreach (TranslatorEditor::ROLES as $stage => $role)
                        <option value="{{ $stage }}">{{ $role }}</option>
                    @endforeach
                </select>
                @if ($i > 0 && $translatorEntries[$i - 1]['stage'] === $entry['stage'])
                    <button type="button" wire:click="raiseTranslator({{ $i }})" title="Remonter" class="text-sm text-blue-700">↑</button>
                @endif
                <button type="button" wire:click="removeTranslator({{ $i }})" title="Retirer" class="text-red-600 text-sm">×</button>
                @if ($entry['text'])
                    <span class="text-xs text-gray-500">nom sans fiche : retirez-le puis choisissez ou créez la personne, sinon il reste en texte</span>
                @endif
                @if ($inputName)
                    <input type="hidden" name="{{ $inputName }}[{{ $i }}][author_id]" value="{{ $entry['author_id'] }}">
                    <input type="hidden" name="{{ $inputName }}[{{ $i }}][text]" value="{{ $entry['text'] }}">
                    <input type="hidden" name="{{ $inputName }}[{{ $i }}][stage]" value="{{ $entry['stage'] }}">
                @endif
            </div>
        @endforeach

        @if ($translatorProblem)
            <div class="text-sm text-red-700">{{ $translatorProblem }}</div>
        @elseif ($translatorEntries)
            <div class="text-xs text-gray-500 mb-1">Libellé : {{ TranslatorEditor::label($translatorEntries) }}</div>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            <input type="text" wire:model.live.debounce.400ms="translatorSearch" wire:keydown.enter.prevent autocomplete="off"
                   @if ($inputName) name="{{ $inputName }}_pending[]" @endif
                   aria-label="Chercher un traducteur" class="border rounded bg-yellow-100 w-64" placeholder="Chercher un traducteur (nom, prénom)...">
            <label class="text-sm">pour :
                <select wire:model="translatorStage" class="w-40 border rounded bg-yellow-100 text-sm">
                    @foreach (TranslatorEditor::ROLES as $stage => $role)
                        <option value="{{ $stage }}">{{ $role }}</option>
                    @endforeach
                </select>
            </label>
            <button type="button" wire:click="addUnknownTranslator" class="text-sm text-blue-700 underline">traducteur inconnu (« ? »)</button>
        </div>
        @foreach ($translatorResults as $id => $label)
            <button type="button" wire:click="pickTranslator({{ $id }})" class="text-sm bg-gray-200 rounded px-2 mx-0.5" wire:key="trr-{{ $id }}">{{ $label }}</button>
        @endforeach
        @if (mb_strlen(trim($translatorSearch)) >= 2 && ! $translatorResults)
            <div class="text-sm italic">Aucune fiche à ce nom : à créer ci-dessous.</div>
        @endif

        <div class="mt-1 text-sm">
            Absent de la base :
            <input wire:model="newTranslatorFirst" wire:keydown.enter.prevent maxlength="32" placeholder="Prénom" aria-label="Prénom du nouveau traducteur"
                   @if ($inputName) name="{{ $inputName }}_pending[]" @endif class="w-32 border rounded bg-yellow-100">
            <input wire:model="newTranslatorLast" wire:keydown.enter.prevent maxlength="32" placeholder="Nom" aria-label="Nom du nouveau traducteur"
                   @if ($inputName) name="{{ $inputName }}_pending[]" @endif class="w-36 border rounded bg-yellow-100">
            <button type="button" wire:click="createTranslator" @disabled(! auth()->user()?->hasMemberRole()) class="bg-gray-500 text-white px-2 rounded disabled:opacity-50">Créer le traducteur</button>
        </div>
        @if ($translatorError !== '')
            <div class="text-sm text-red-700">{{ $translatorError }}</div>
        @endif
    </div>
</div>
