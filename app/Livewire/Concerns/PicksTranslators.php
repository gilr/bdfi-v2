<?php

namespace App\Livewire\Concerns;

use App\Bdfi\Translators\TranslatorEditor;
use App\Models\Author;

/**
 * Choix des traducteurs et réviseurs d'un texte, personne par personne, dans un formulaire d'administration
 * (vue livewire.partials.traducteurs). L'enregistrement est fait par TranslatorEditor::save().
 */
trait PicksTranslators
{
    /** @var array<int, array{author_id: ?int, text: ?string, stage: int, label: string}> */
    public array $translatorEntries = [];

    /** Rôle de la prochaine personne ajoutée (étape : 1 = traduction, 2 et plus = révisions) */
    public int|string $translatorStage = 1;
    public string $translatorSearch = '';
    /** @var array<int, string> numéro de fiche => nom */
    public array $translatorResults = [];
    public string $newTranslatorLast = '';
    public string $newTranslatorFirst = '';
    public string $translatorError = '';

    /** Charge des traducteurs : ceux d'une œuvre, ou la saisie précédente après une erreur */
    protected function loadTranslators(mixed $entries): void
    {
        $this->resetTranslators();
        $entries = array_filter(is_array($entries) ? $entries : [], 'is_array');
        $authors = Author::whereIn('id', array_filter(array_column($entries, 'author_id'), 'is_numeric'))->get()->keyBy('id');

        foreach ($entries as $entry) {
            $id = $entry['author_id'] ?? null;
            $author = is_numeric($id) ? $authors->get((int) $id) : null;
            $text = is_string($entry['text'] ?? null) && trim($entry['text']) !== '' ? trim($entry['text']) : null;
            $this->translatorEntries[] = [
                'author_id' => $author?->id,
                'text'      => $author ? null : $text,
                'stage'     => (int) ($entry['stage'] ?? 1),
                'label'     => $author ? TranslatorEditor::personLabel($author) : ($text ?? '? (inconnu)'),
            ];
        }
        $this->arrangeTranslators();
    }

    protected function resetTranslators(): void
    {
        $this->reset(['translatorEntries', 'translatorStage', 'translatorSearch', 'translatorResults',
            'newTranslatorLast', 'newTranslatorFirst', 'translatorError']);
    }

    /** Les traducteurs d'abord, puis les réviseurs ; l'ordre dans un même rôle est gardé */
    private function arrangeTranslators(): void
    {
        foreach ($this->translatorEntries as &$entry) {
            $entry['stage'] = max(1, (int) $entry['stage']);
        }
        unset($entry);
        usort($this->translatorEntries, fn ($a, $b) => $a['stage'] <=> $b['stage']);
    }

    /** Ce qui empêche d'enregistrer les traducteurs, ou null */
    protected function translatorProblem(): ?string
    {
        $pending = trim($this->translatorSearch) !== ''
            ? trim($this->translatorSearch)
            : trim($this->newTranslatorFirst . ' ' . $this->newTranslatorLast);

        return $pending !== ''
            ? TranslatorEditor::pendingMessage($pending)
            : TranslatorEditor::problem($this->translatorEntries);
    }

    public function updatedTranslatorEntries(): void
    {
        $this->arrangeTranslators();
    }

    public function updatedTranslatorSearch(): void
    {
        $this->translatorError = '';
        $this->translatorResults = mb_strlen(trim($this->translatorSearch)) < 2
            ? [] : TranslatorEditor::search($this->translatorSearch, 10);
    }

    public function pickTranslator($authorId): void
    {
        $this->translatorError = '';
        $author = Author::find($authorId);
        if ($author && $this->addTranslatorEntry($author)) {
            $this->reset('translatorSearch', 'translatorResults');
        }
    }

    public function addUnknownTranslator(): void
    {
        $this->translatorError = '';
        $this->addTranslatorEntry(null);
    }

    public function removeTranslator($index): void
    {
        $this->translatorError = '';
        unset($this->translatorEntries[(int) $index]);
        $this->translatorEntries = array_values($this->translatorEntries);
    }

    /** Remonte d'un rang, parmi les personnes de même rôle */
    public function raiseTranslator($index): void
    {
        $i = (int) $index;
        $entries = $this->translatorEntries;
        if (isset($entries[$i], $entries[$i - 1]) && $entries[$i]['stage'] === $entries[$i - 1]['stage']) {
            [$entries[$i - 1], $entries[$i]] = [$entries[$i], $entries[$i - 1]];
            $this->translatorEntries = $entries;
        }
    }

    /** Personne absente de la base : fiche « non auteur », ou la fiche qui porte déjà exactement ce nom */
    public function createTranslator(): void
    {
        abort_unless(auth()->user()?->hasMemberRole(), 403);
        $this->translatorError = '';

        $last = trim($this->newTranslatorLast);
        $first = trim($this->newTranslatorFirst);
        if ($last === '' || mb_strlen($last) > 32 || mb_strlen($first) > 32) {
            $this->translatorError = 'Nouveau traducteur : le nom est obligatoire ; nom et prénom : 32 caractères au maximum.';

            return;
        }

        try {
            [$author] = TranslatorEditor::person($last, $first);
        } catch (\InvalidArgumentException $e) {
            $this->translatorError = $e->getMessage();

            return;
        }
        if ($this->addTranslatorEntry($author)) {
            $this->reset('newTranslatorLast', 'newTranslatorFirst');
        }
    }

    private function addTranslatorEntry(?Author $author): bool
    {
        $entry = [
            'author_id' => $author?->id, 'text' => null, 'stage' => max(1, (int) $this->translatorStage),
            'label' => $author ? TranslatorEditor::personLabel($author) : '? (inconnu)',
        ];
        if (in_array($entry, $this->translatorEntries, false)) {
            $this->translatorError = "« {$entry['label']} » est déjà dans la liste avec ce rôle.";

            return false;
        }
        if ($problem = TranslatorEditor::problem([...$this->translatorEntries, $entry])) {
            $this->translatorError = $problem;

            return false;
        }
        $this->translatorEntries[] = $entry;
        $this->arrangeTranslators();

        return true;
    }
}
