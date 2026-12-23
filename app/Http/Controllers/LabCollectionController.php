<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Labs : essais de mise en forme de la page collection, sur quelques collections seulement.
 *
 * Mêmes données que la page publique /collections/{slug} (CollectionController::page), affichées
 * avec l'habillage du site mais un modèle au choix. Chaque modèle est un fichier de
 * resources/views/admin/labs/collections/formes/ : en ajouter un suffit à le proposer.
 */
class LabCollectionController extends Controller
{
    /** Collections proposées d'office (slug), choisies pour leur variété : taille, sous-collections, numérotation */
    public const SAMPLES = ['anticipation-3', 'folio-sf-fantasy', 'lunes-d-encre', 'titres-sf'];

    private const FORMS_DIR = 'admin/labs/collections/formes';
    private const DEFAULT_FORM = 'actuelle';

    /** Accueil de l'essai : collections fixes + recherche d'une autre collection (slug, n° ou extrait du nom) */
    public function index(Request $request)
    {
        $samples = Collection::whereIn('slug', self::SAMPLES)
            ->with(['publisher:id,name'])
            ->withCount('publications')
            ->get()
            ->sortBy(fn ($c) => array_search($c->slug, self::SAMPLES))
            ->values();

        $search = trim((string) $request->query('collection', ''));
        $found = collect();
        if ($search !== '') {
            $exact = Collection::where('slug', $search)
                ->when(ctype_digit($search), fn ($q) => $q->orWhere('id', (int) $search))
                ->first();
            if ($exact) {
                return redirect('/admin/labs/collections/' . $exact->slug);
            }

            $found = Collection::where('name', 'like', '%' . $search . '%')
                ->orWhere('alt_names', 'like', '%' . $search . '%')
                ->with(['publisher:id,name'])
                ->withCount('publications')
                ->orderBy('name')
                ->limit(30)
                ->get();
        }

        return view('admin.labs.collections.index', [
            'samples' => $samples,
            'search'  => $search,
            'found'   => $found,
            'forms'   => $this->forms(),
        ]);
    }

    /** Page collection, avec le modèle demandé (?forme=...) */
    public function page(Request $request, string $slug)
    {
        $results = Collection::with(['publications.authors', 'publisher', 'parent.publisher', 'subcollections.publisher'])
            ->firstWhere('slug', $slug);
        abort_unless($results, 404);

        $forms = $this->forms();
        $form = (string) $request->query('forme', self::DEFAULT_FORM);
        if (!in_array($form, $forms, true)) {
            $form = self::DEFAULT_FORM;
        }

        // Liste détaillée (front.collections._mix) : textes, cycles et traducteurs chargés en une fois,
        // et non ligne par ligne. La forme actuelle ne s'en sert pas.
        if ($form !== self::DEFAULT_FORM) {
            $results->publications->load(['titles.cycles', 'titles.translatorAuthors']);
        }

        // Contexte de la zone collections (habillage du site, menu d'index...)
        $context = (new CollectionController())->context;
        $context['page'] = $results->name;

        $info = buildRecordInfo($context['filament'], $context['area'], $results);
        $has_new_editions = $results->publications()->whereNotNull('first_edition_id')->exists();

        return view('admin.labs.collections.fiche',
            compact('results', 'info', 'has_new_editions', 'forms', 'form'), $context);
    }

    /** Modèles disponibles : noms des fichiers du dossier des formes, la forme actuelle en premier */
    private function forms(): array
    {
        return collect(File::files(resource_path('views/' . self::FORMS_DIR)))
            ->map(fn ($f) => str_replace('.blade.php', '', $f->getFilename()))
            ->filter(fn ($name) => preg_match('/^[a-z0-9-]+$/', $name))
            ->sortBy(fn ($name) => $name === self::DEFAULT_FORM ? '' : $name)
            ->values()
            ->all();
    }
}
