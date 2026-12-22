<?php

namespace App\Livewire;

use App\Bdfi\Translators\NameLookalikes;
use App\Bdfi\Translators\TranslatorLinker;
use App\Models\Title;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

/**
 * Outils : rattache les traducteurs des œuvres (champ texte) aux fiches auteurs, en créant une fiche
 * « non auteur » pour chaque nom sans fiche. Simulation d'abord, sans rien écrire ; peut être relancé.
 * Réservé aux administrateurs (admin et sysadmin).
 */
class TranslatorLinkTool extends Component
{
    protected static $middlewares = [
        'auth.bdfiadmin',
        'admin.maintenance',
    ];

    public string $message = '';

    public string $error = '';

    /** Résultat de la simulation, affiché une fois : trop volumineux pour être gardé d'une requête à l'autre */
    protected ?array $plan = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);
    }

    public function simulate(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);

        $this->reset('message', 'error');
        $this->plan = TranslatorLinker::plan();
    }

    public function run(): void
    {
        abort_unless(auth()->user()?->hasAdminRole(), 403);

        $this->reset('message', 'error');
        @set_time_limit(300);

        $lock = Cache::lock('translator-link-tool', 300);
        if (! $lock->get()) {
            $this->error = 'Un rattachement est déjà en cours : attendre sa fin, puis relancer la simulation.';

            return;
        }
        try {
            $done = TranslatorLinker::run();
        } finally {
            $lock->release();
        }

        $this->plan = TranslatorLinker::plan();
        $this->message = "Rattachement terminé : {$done['created']} fiche(s) créée(s), {$done['added']} liaison(s) ajoutée(s), "
            . "{$done['removed']} retirée(s).";
    }

    public function render()
    {
        $unresolved = $this->plan['unresolved'] ?? [];

        return view('livewire.translator-link-tool', [
            'plan' => $this->plan,
            'lookalikes' => $this->plan !== null ? NameLookalikes::find($this->plan['create']) : [],
            'titles' => Title::whereIn('id', collect($unresolved)->flatten()->unique()->take(500))
                ->get(['id', 'name', 'slug'])->keyBy('id'),
        ]);
    }
}
