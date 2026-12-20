<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\RevisionPresenter;
use Illuminate\Http\Request;

/**
 * Historique de la base (zone admin) : toutes les modifications, paginées, filtrables par type de fiche.
 * Version complète du petit historique de la page /site.
 * Contributeur et plus. Champs privés (notes de travail) et auteurs des modifications : membre et plus.
 */
class AdminHistoryController extends Controller
{
    public const PAR_PAGE = 50;

    public function index(Request $request)
    {
        $user = auth()->user();
        $isMember = $user->hasMemberRole();

        // Types de fiches proposés au filtre : ceux du paramétrage (config/revisions.php), par libellé
        $types = collect(config('revisions.types', []))
            ->reject(fn ($config, $class) => in_array($class, config('revisions.types_exclus', [])))
            ->map(fn ($config) => $config['type'])
            ->sort();

        $type = $request->query('type');
        if (!$types->has($type)) {
            $type = null;
        }

        $query = RevisionPresenter::query();
        if (!$isMember) {
            $query->whereNotIn('key', config('revisions.champs_prives', []));
        }
        if ($type) {
            $query->where('revisionable_type', $type);
        }

        $revisions = $query->paginate(self::PAR_PAGE)->withQueryString();
        $entries = (new RevisionPresenter)->present($revisions->items());

        $users = $isMember
            ? User::whereIn('id', $entries->pluck('userId')->filter()->unique())->pluck('name', 'id')
            : collect();

        return view('admin.historique-base', compact('revisions', 'entries', 'types', 'type', 'users', 'isMember'));
    }
}
