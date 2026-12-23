<?php

namespace App\Livewire;

use App\Bdfi\AuthorCounters;
use App\Bdfi\Translators\NameLookalikes;
use App\Bdfi\Translators\TranslatorLinker;
use App\Models\Title;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

/**
 * Rapport de contrôle des traducteurs : noms du libellé non rattachés à une fiche, liaisons qui ne suivent plus
 * le libellé, compteurs faux. Consultation pour tous ceux qui voient les rapports ; corrections réservées aux
 * administrateurs (admin et sysadmin). Tout est relu à chaque affichage : rien n'est gardé d'une requête à l'autre.
 */
class TranslatorControlReport extends Component
{
    protected static $middlewares = [
        'auth.bdfiadmin',
        'admin.maintenance',
    ];

    /** Lignes affichées au plus par tableau (le total est toujours donné) */
    public const SHOWN = 200;

    /** Œuvres citées au plus pour un nom */
    public const SAMPLES = 5;

    public string $message = '';

    public string $error = '';

    /** Rattache les noms qui ont une fiche et retire les liaisons périmées ; ne crée aucune fiche */
    public function linkExisting(): void
    {
        $this->locked(function () {
            $done = TranslatorLinker::linkExisting();
            $this->message = "{$done['added']} liaison(s) ajoutée(s), {$done['removed']} retirée(s).";
        });
    }

    /** Crée la fiche « non auteur » d'un nom et la rattache à ses œuvres */
    public function createPerson(string $key): void
    {
        $this->locked(function () use ($key) {
            $done = TranslatorLinker::createPerson($key);
            if ($done === null) {
                $this->error = 'Ce nom n\'est plus à créer : la liste ci-dessous est à jour.';
            } else {
                $this->message = "Fiche créée pour {$done['nom_bdfi']}, rattachée à {$done['added']} œuvre(s).";
            }
        });
    }

    public function fixCounters(): void
    {
        $this->locked(function () {
            $this->message = 'Compteurs corrigés (' . AuthorCounters::refreshAll() . ' mise(s) à jour).';
        });
    }

    /** Une correction à la fois, partagée avec l'outil « Rattacher les traducteurs » */
    private function locked(callable $fix): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);
        $this->reset('message', 'error');

        $lock = Cache::lock('translator-link-tool', 300);
        if (! $lock->get()) {
            $this->error = 'Un rattachement est déjà en cours : attendre sa fin, puis recharger la page.';

            return;
        }
        try {
            $fix();
        } finally {
            $lock->release();
        }
    }

    public function render()
    {
        $plan = TranslatorLinker::plan();
        $differences = AuthorCounters::differences();

        // Liaisons à ajouter : vers une fiche existante, ou en attente d'une fiche à créer
        $existing = [];
        $titlesOf = [];
        foreach ($plan['add'] as $link) {
            if (is_int($link['author'])) {
                $existing[] = $link;
            } else {
                $titlesOf[$link['author']][] = $link['title_id'];
            }
        }

        $lookalikes = [];
        foreach ($plan['create'] ? NameLookalikes::find($plan['create']) : [] as $pair) {
            $lookalikes[$pair['name']][] = $pair;
        }

        $stale = array_merge(
            array_map(fn ($l) => ['title_id' => $l['title_id'], 'author_id' => $l['author'], 'stage' => $l['stage'], 'add' => true], $existing),
            array_map(fn ($l) => ['title_id' => $l->title_id, 'author_id' => $l->author_id, 'stage' => $l->stage, 'add' => false], $plan['remove'])
        );
        usort($stale, fn ($a, $b) => [$a['title_id'], $a['stage'], $a['add']] <=> [$b['title_id'], $b['stage'], $b['add']]);

        $create = array_slice($plan['create'], 0, self::SHOWN, true);
        $unresolved = array_slice($plan['unresolved'], 0, self::SHOWN, true);
        $shownStale = array_slice($stale, 0, self::SHOWN);
        $ids = collect($titlesOf)->only(array_keys($create))->merge($unresolved)->flatMap(fn ($ids) => array_slice($ids, 0, self::SAMPLES))
            ->merge(array_column($shownStale, 'title_id'))->unique();

        return view('livewire.translator-control-report', [
            'create' => $create, 'createTotal' => count($plan['create']), 'titlesOf' => $titlesOf, 'lookalikes' => $lookalikes,
            'unresolved' => $unresolved, 'unresolvedTotal' => count($plan['unresolved']),
            'stale' => $shownStale, 'staleTotal' => count($stale), 'kept' => $plan['kept'],
            'differences' => array_slice($differences, 0, self::SHOWN), 'differencesTotal' => count($differences),
            'titles' => Title::whereIn('id', $ids)->get(['id', 'name', 'translators'])->keyBy('id'),
            'authors' => \App\Models\Author::withTrashed()->whereIn('id', array_column($shownStale, 'author_id'))
                ->get(['id', 'name', 'first_name', 'deleted_at'])->keyBy('id'),
            'canFix' => (bool) auth()->user()?->hasAdminRole(),
        ]);
    }
}
