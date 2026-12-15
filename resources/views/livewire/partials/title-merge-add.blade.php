{{-- Fusion de textes : ajout d'un texte à la liste par son numéro de fiche --}}
<div class="mb-4 text-sm">
    Ajouter un texte (n° de fiche) :
    <input type="text" wire:model="addId" wire:keydown.enter="add" class="border p-1 w-24 bg-yellow-100" />
    <button wire:click="add" class="bg-gray-300 border border-blue-800 rounded px-2 py-1">Ajouter</button>
</div>
