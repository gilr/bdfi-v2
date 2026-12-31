<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAuthorRequest;
use App\Http\Requests\StoreAuthorRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use App\Models\AwardWinner;
use App\Models\Country;
use App\Models\Author;
use App\Models\Title;
use DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class AuthorController extends Controller
{
    public $context = [
        'area'     => 'auteurs',
        'title'    => 'Auteurs',
        'extended' => 'au nom légal et variantes de nom',
        'icon'     => 'auteur.png',
        'filament' => 'authors',
        'page'     => '',
        'digit'    => 0
    ];

    /** Fiches de la zone : accueil, index et adresse incomplète (redéfini par la zone traducteurs) */
    protected function zoneAuthors()
    {
        return Author::authors();
    }

    /** @return array{0: bool, 1: bool} chercher parmi les auteurs d'œuvres, parmi les traducteurs */
    protected function searchScopes(Request $request): array
    {
        // Cases « œuvres » (o) et « traductions » (t) ; aucune des deux (barre d'index, ancienne adresse) : œuvres
        $translations = $request->input('t') === 'on';

        return [$request->input('o') === 'on' || ! $translations, $translations];
    }

    /**
     * Accueil de la zone
     */
    public function welcome()
    {
        $countries = Country::select('name', 'code')
            ->orderBy('name', 'asc')
            ->get();
        $results = Author::authors()->orderBy('updated_at', 'desc')
            ->limit(25)
            ->get();

        // Anniversaires du jour (comme en page d'accueil du site), affichés en fin de page (_welcome-fin)
        $births = Author::getBirthsOfDay();
        $deaths = Author::getDeathsOfDay();

        return view('front._generic.welcome', compact('countries', 'results', 'births', 'deaths'), $this->context);
    }

    /**
     * Condition de recherche sur le nom et le prénom : chaque mot du texte doit figurer
     * dans le nom ou dans le prénom, quel que soit l'ordre ("Stephen King", "King Stephen",
     * "Ursula Le Guin"...). Avec un seul mot, équivaut à : name LIKE %mot% OR first_name LIKE %mot%.
     */
    private function whereNameMatches($query, ?string $text): void
    {
        $words = preg_split('/\s+/', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
        $query->where(function ($q) use ($words) {
            foreach ($words as $word) {
                $q->where(function ($w) use ($word) {
                    $w->where('name', 'like', '%' . $word . '%')
                      ->orWhere('first_name', 'like', '%' . $word . '%');
                });
            }
        });
    }

    public function search(Request $request)
    {

        $pagin = 1000;
        $user = Auth::user();
        if ($user)
        {
            $pagin = $user->items_par_page;
        }

        $text = $request->input('s');
        $large = $request->input('m');

        [$works, $translations] = $this->searchScopes($request);

        $results = Author::where(function ($query) use ($works, $translations) {
            if ($works) {
                $query->orWhere(fn ($q) => $q->authors());
            }
            if ($translations) {
                $query->orWhere(fn ($q) => $q->translators());
            }
        })->where(function($query) use($text, $large) {
            // Recherche sur nom et prénom (dans n'importe quel ordre : "Stephen King", "King Stephen"...)
            $this->whereNameMatches($query, $text);

            if ($large === "on")
            {
                // recherche étendue
                // ...aux noms légal et aux noms alternatifs
                $query->orWhere('legal_name', 'like', '%' . $text .'%');
                $query->orWhere('alt_names', 'like', '%' . $text .'%');
            }
        })
        ->orderBy('name', 'asc')
        ->simplePaginate($pagin)
        ->withQueryString();

/*
            $results = Author::where(function($query) use($text) {
                $query->where ('name', 'like', '%' . $text .'%')
                ->orWhere('cycle', 'like', '%' . $text .'%')
                ->orWhere('information', 'like', '%' . $text .'%')
                ->orWhereRaw("SOUNDEX('$text') = SOUNDEX(name)");
            })->orderBy('name', 'asc')->paginate(60);
*/
        // Pour l'instant, dans tous les cas on aiguille sur la page de choix
        $this->context['page'] = "recherche \"$text\"";
        return view ('front._generic.choix', compact('text', 'results', 'large', 'works', 'translations'), $this->context);
    }

    /**
     * Index par initiale
     */
    public function index(Request $request, $initial)
    {

        $pagin = 1000;
        $user = Auth::user();
        if ($user)
        {
            $pagin = $user->items_par_page;
        }
        $this->context['page'] = 'Index ' . strtoupper($initial);
        if ((strlen($initial) == 1) && ctype_alpha($initial))
        {
            $results = $this->zoneAuthors()->where('is_visible', 1)
                ->where('name', 'like', $initial.'%')
                ->orderBy('name', 'asc')
                ->simplePaginate($pagin)
                ->withQueryString();

            return view('front._generic.index', compact('initial', 'results'), $this->context);
        }
        else
        {
            $request->session()->flash('warning', 'Vous semblez vous être perdu dans un lieu dédié aux initiales, mais avec une initiale non constituée d\'une lettre unique ("'.$initial.'" ?!). Vous avez pris des risques. Pour le coup, vous êtes renvoyé directement vers l\'accueil de la zone ' . $this->context['area'] . '...');
            return redirect($this->context['area']);
        }
    }

    public function index_pays(Request $request)
    {
        $this->context['page'] = 'Index pays';
        $countries = Country::select('name', 'code')
            ->orderBy('name', 'asc')
            ->get();

        return view('front.auteurs.indexpays', compact('countries'), $this->context);
    }

    /**
     * Index des auteurs par pays : /auteurs/pays/{pays}
     */
    public function pays(Request $request, $text)
    {

        $pagin = 1000;
        $user = Auth::user();
        if ($user)
        {
            $pagin = $user->items_par_page;
        }

        $this->context['page'] = 'Index ' . ucfirst($text);
        $this->context['subarea'] = 'pays';
        $this->context['subtitle'] = 'Pays';
        if ($searched_country = Country::where('name', $text)->get())
        {
            $pays = $searched_country[0]->name;
            $countries = Country::select('name', 'code')
                ->orderBy('name', 'asc')
                ->get();
            $results = Author::authors()->where('is_visible', 1)
                ->where('country_id', $searched_country[0]->id)
                ->orderBy('name', 'asc')
                ->simplePaginate(1000)
                ->withQueryString();

            return view('front.auteurs.pays', compact('pays', 'countries', 'results'), $this->context);
        }
    }

    /**
     * Page auteur... ou renvoi vers une initiale... ou page de choix : /auteurs/{pattern}
     */
    public function page(Request $request, $text)
    {
        // Galerie : publications par ordre chronologique (dates AAAA-MM-JJ, donc tri alphabétique = chronologique ;
        // les dates inconnues, nulles ou en 0000, passent naturellement en tête), puis par id à date égale
        if (($results=Author::with([
                'publications' => fn ($q) => $q->orderBy('approximate_parution')->orderBy('publications.id'),
                'publications.publisher',
                'websites.website_type',
            ])
            // Compteurs lus par la fiche (referencesCount...) : calculés dans la même requête
            ->withCount(['references', 'signatures', 'relations', 'inverserelations'])
            ->firstWhere('slug', $text)) && ($results->is_visible == 1))
        {
            // /auteurs/{slug}
            $this->context['page'] = $results->fullName;
            $id = $results->id;

            // Envoi du type pour simplifier le code de la vue d'affichage
            $refs = $results->references;   // relation chargée une fois, réutilisée par la vue
            if ($results->referencesCount == 0)
            {
                $type = 'normal';
            }
            else if ($results->referencesCount == 1)
            {
                $type = 'redirect';
            }
            else if ($results->referencesCount == 2)
            {
                $type = 'collaboration';
            }
            else
            {
                // if ($results->referencesCount > 2)
                $type = 'multi';
            }

            if ($type == 'normal')
            {
                // Dans le cas "normal" (auteur sans référence),
                // on prends tous les titres sous ce nom ou sous signature
                // Gros bug ?! ?!
                //$plucked = $results->signatures()->pluck('signatures.id');
                $plucked = $results->signatures()->pluck('signatures.signature_id');
                $plucked->prepend($id);
            }
            else
            {
                // Dans le cas "pseudonyme" (auteur sans aucune référence),
                // on ne prends que les titres sous ce nom
                $plucked = collect([]);
                $plucked->prepend($id);
            }
            $bibliofull = Title::join('author_title', 'titles.id', '=', "author_title.title_id")
                            ->join('authors', 'authors.id', '=', "author_title.author_id")
                            ->whereIn('authors.id', $plucked)
                            ->orderBy('copyright', 'asc')
                            ->select('titles.*')
                            ->with(['authors', 'publications.collections', 'publications.publisher', 'parent', 'variants'])
                            ->get();

            if ($type != 'normal')
            {
                $full2 = new \Illuminate\Database\Eloquent\Collection;
                foreach ($bibliofull as $t)
                {
                    if ($t->parent_id === NULL)
                    {
                        $full2[] = $t;
                    }
                    else
                    {
                        $full2[] = $t->parent;
                    }
                }
                $bibliofull = $full2;
            }

            // Un texte et sa variante signés du même nom mènent au même parent : il n'est affiché qu'une fois
            $bibliofull = $bibliofull->unique('id')->values();

            // Traductions et révisions, sous les mêmes noms que la bibliographie
            $traducteurIds = $plucked->map(fn ($i) => (int) $i)->all();
            $traductions = Title::whereIn('id', DB::table('title_translator')->whereIn('author_id', $traducteurIds)->whereNull('deleted_at')->select('title_id'))
                            ->with(['authors', 'translatorAuthors'])
                            ->orderBy('copyright')->orderBy('name')
                            ->get();

            // Zone traducteurs : une personne sans traduction n'a que sa page auteur
            if ($this->context['area'] === 'traducteurs' && $traductions->isEmpty())
            {
                return redirect('auteurs/' . $results->slug);
            }

            // Détermination des autres pseudonymes de la ou des auteurs "références"
            $autres_pseudos = NULL;
            if ($results->referencesCount > 0)
            {
                $premier = 0;
                $query = "";
                foreach ($refs as $ref)
                {
                    if ($premier == 0)
                    {
                        $query = sprintf("SELECT * FROM authors a INNER JOIN signatures ON a.id = signature_id WHERE (author_id='%s'", $ref->id);
                    }
                    else
                    {
                        $query = $query . sprintf(" OR author_id='%s'", $ref->id);
                    }
                    $premier += 1;
                }
                // Bien entendu, exclure la signature courante !
                $query = $query . sprintf(") AND signature_id<>'%s'", $id);
                // ... et les "Trashed" !!!
                $query = $query . sprintf(" AND signatures.deleted_at is NULL");
                $rrr = DB::select($query);
                // Moyen détourné pour caster le résultat stdClass en modèle Laravel :
                $autres_pseudos = Author::hydrate($rrr);
            }
            $award_years = AwardWinner::where('author_id', $id)->orWhere('author2_id', $id)->orWhere('author3_id', $id)->get('year')->sort()->unique('year')->toArray();

            $info = buildRecordInfo($this->context['filament'], $this->context['area'], $results);
            return view ('front._generic.fiche', compact('results', 'award_years', 'type', 'autres_pseudos', 'bibliofull', 'traductions', 'traducteurIds', 'info'), $this->context);
        }
        else if ((strlen($text) == 1) && ctype_alpha($text))
        {
            // /auteurs/{i}
            // Une caractère seul est passé  => on renvoit sur l'initiale
            $request->session()->flash('warning', 'L\'URL utilisée ("/'.$this->context['area'].'/'.$text.'") ne correspond pas à l\'URL des index ("/'.$this->context['area'].'/index/'.$text.'"), mais comme on est sympa, on a travaillé pour vous rediriger sur l\'index adéquat. Hop.');
            return redirect($this->context['area'] . "/index/$text");
        }
        else
        {
            // /auteurs/{pattern}
            // Recherche de tous les auteurs avec le pattern fourni
            $results = $this->zoneAuthors()->where('is_visible', 1)->where(function($query) use($text) {
                                $this->whereNameMatches($query, $text);
                            })
                            ->orderBy('name', 'asc')
                            ->paginate(60)->withQueryString();

            if ($results->count() == 0) {
                // Aucun résultat, redirection vers l'accueil auteurs
                $request->session()->flash('warning', 'Le nom ou l\'extrait de nom demandé ("' . $text . '") n\'est pas trouvé. Vous avez été redirigé sur l\'accueil de la zone ' . $this->context['area'] . '.');
                return redirect($this->context['area']);
            }
            else if($results->count() == 1)
            {
                // Un résultat unique, on redirige gentiment vers sa fiche avec un éventuel avertissement
                // (la fiche complète - bibliographie, pseudonymes, prix - n'est construite que par l'accès direct par slug)
                $author = $results[0];
                if (strtolower($text) != strtolower($author->name)) {
                    $request->session()->flash('warning', 'Le nom demandé ("' . $text . '") n\'existe pas exactement sous cette forme. Mais comme chez BDFI on est cool, on a fouillé un peu et on vous a trouvé un résultat possible. Essayez quand même d\'indiquer un nom exact la prochaine fois, ou passez par le moteur de recherche.');
                }
                return redirect($this->context['area'] . '/' . $author->slug);
            }
            else
            {
                $this->context['page'] = "/$text/";
                $large = "";
                // Résultats multiples, on propose une page de choix
                $request->session()->flash('warning', 'Le nom ou l\'extrait de nom demandé ("' . $text . '") n\'existe pas de façon unique. Nous vous redirigeons vers une page de choix en espérant que vous y trouviez votre bonheur. Utilisez de préférence notre moteur de recherche.');
                // Page de choix sur base du pattern fourni
                return view ('front._generic.choix', compact('text', 'results','large'), $this->context);
            }
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        // Après une création (redirection depuis store), la session porte l'auteur créé
        return view('admin.formulaires.creer_auteur', $this->context + [
            'status'    => session('status'),
            'id'        => session('id'),
            'label'     => session('label'),
            'countries' => $this->countryOptions(),
            'unknownCountryId' => Country::where('name', '?')->value('id'),
        ]);
    }

    /**
     * Pays pour la liste du formulaire : "Inconnu", puis les plus fréquents chez les auteurs, puis tous les autres
     * par ordre alphabétique.
     * @return array{frequent: \Illuminate\Support\Collection, others: \Illuminate\Support\Collection}
     */
    private function countryOptions(): array
    {
        $frequentIds = DB::table('authors')->whereNull('deleted_at')->whereNotNull('country_id')
            ->select('country_id', DB::raw('count(*) as n'))->groupBy('country_id')
            ->orderByDesc('n')->limit(8)->pluck('country_id')->all();

        $all = Country::orderBy('name')->get(['id', 'name'])->reject(fn ($c) => $c->name === '?');

        return [
            'frequent' => collect($frequentIds)->map(fn ($id) => $all->firstWhere('id', $id))->filter()->values(),
            'others'   => $all->reject(fn ($c) => in_array($c->id, $frequentIds))->values(),
        ];
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreAuthorRequest $request)
    {
        $validated = $request->validated();

        $name = trim($validated['name']);
        $firstName = filled($validated['first_name'] ?? null) ? trim($validated['first_name']) : null;

        // Doublon : même nom et même prénom (vide = absent), comme la recherche de l'import.
        // Création seulement si l'homonymie est confirmée.
        if (!$request->boolean('homonym')) {
            $duplicates = Author::where('name', $name)
                ->where(fn ($q) => $firstName === null
                    ? $q->whereNull('first_name')->orWhere('first_name', '')
                    : $q->where('first_name', $firstName))
                ->get(['id', 'name', 'first_name', 'slug', 'birth_date', 'date_death']);

            if ($duplicates->isNotEmpty()) {
                return back()->withInput()
                    ->with('duplicates', $duplicates->map(fn ($a) => [
                        'id'    => $a->id,
                        'label' => trim(($a->first_name ?? '') . ' ' . $a->name),
                        'slug'  => $a->slug,
                        'dates' => ($a->birth_date ?: '?') . ' / ' . ($a->date_death ?: '?'),
                    ])->all())
                    ->withErrors(['name' => 'Un auteur de même nom et prénom existe déjà : vérifiez ci-dessous, '
                        . 'puis cochez « Créer quand même » s\'il s\'agit d\'un homonyme.']);
            }
        }

        $auteur = Author::create([
            'name' => $name,
            'first_name' => $firstName,
            'country_id' => $validated['country_id'],
            'gender' => $validated['gender'] ?? \App\Enums\AuthorGender::INCONNU->value,
            'birth_date' => filled($validated['birth_date'] ?? null) ? $validated['birth_date'] : '0000-00-00',
            'date_death' => filled($validated['date_death'] ?? null) ? $validated['date_death'] : '0000-00-00',
            'is_pseudonym' => $request->boolean('is_pseudonym'),
            'is_author' => ! $request->boolean('translator_only'),
            'quality' => 'vide',
            'is_visible' => true,
        ]);

        // Redirection (POST/redirect/GET) : un rafraîchissement de la page ne recrée pas l'auteur
        return redirect('/admin/formulaires/ajout-auteur')->with([
            'status' => true,
            'id'     => $auteur->id,
            'label'  => trim(($auteur->first_name ?? '') . ' ' . $auteur->name),
        ]);
    }

}
