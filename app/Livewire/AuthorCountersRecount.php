<?php

namespace App\Livewire;

use App\Bdfi\AuthorCounters;
use Livewire\Component;

/**
 * Outils : recompte les œuvres et traductions des fiches auteurs (authors.titles_count,
 * authors.translations_count, et is_author pour une fiche qui a désormais une œuvre).
 * Analyse d'abord, sans rien écrire ; la correction n'écrit que les fiches en écart.
 * Réservé aux administrateurs (admin et sysadmin).
 */
class AuthorCountersRecount extends Component
{
    protected static $middlewares = [
        'auth.bdfiadmin',
        'admin.maintenance',
    ];

    /** Écarts affichés au plus (le total est toujours donné) */
    public const SHOWN = 200;

    /** @var array<int, array<string, mixed>>|null null tant que l'analyse n'a pas été lancée */
    public ?array $differences = null;

    public int $total = 0;

    public string $message = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);
    }

    public function analyse(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);

        $this->message = '';
        $differences = AuthorCounters::differences();
        $this->total = count($differences);
        $this->differences = array_map(fn ($row) => (array) $row, array_slice($differences, 0, self::SHOWN));
    }

    public function fix(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);

        $changed = AuthorCounters::refreshAll();
        $this->analyse();
        $this->message = $changed === 0
            ? 'Rien à corriger : tous les compteurs étaient justes.'
            : "Compteurs corrigés ({$changed} mise(s) à jour).";
    }

    public function render()
    {
        return view('livewire.author-counters-recount');
    }
}
