<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCycleRequest;
use App\Http\Requests\StoreCycleRequest;
use Illuminate\Http\Request;
use App\Models\Cycle;
use Illuminate\Support\Facades\Auth;

class CycleController extends Controller
{
    public $context = [
        'area'     => 'series',
        'title'    => 'Cycles, séries',
        'extended' => 'aux titres originaux et aux variantes',
        'icon'     => 'series.png',
        'filament' => 'cycles',
        'page'     => '',
        'digit'    => 1
    ];

    /**
     * Accueil de la zone
     */
    public function welcome()
    {
        $results = Cycle::orderBy('updated_at', 'desc')
            ->limit(25)
            ->get();

        return view('front._generic.welcome', compact('results'), $this->context);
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

        $results = Cycle::where(function($query) use($text, $large)
        {
            $query->where('name', 'like', '%' . $text .'%');
            if ($large === "on")
            {
                // recherche étendue
                $query->orWhere('alt_names', 'like', '%' . $text .'%');
                $query->orWhere('vo_names', 'like', '%' . $text .'%');
            }
        })
        ->orderBy('name', 'asc')
        ->simplePaginate($pagin)
        ->withQueryString();

        // Pour l'instant, dans tous les cas on aiguille sur la page de choix
        $this->context['page'] = "recherche \"$text\"";
        return view ('front._generic.choix', compact('text', 'results','large'), $this->context);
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

        if ((strlen($initial) == 1) && ctype_alpha($initial))
        {
            $this->context['page'] = 'Index ' . strtoupper($initial);
            $results = Cycle::where('name', 'like', $initial.'%')
                ->orderBy('name', 'asc')
                ->simplePaginate($pagin)
                ->withQueryString();

            return view('front._generic.index', compact('initial', 'results'), $this->context);
        }
        else if ((strlen($initial) == 1) && ctype_digit($initial))
        {
            $this->context['page'] = 'Index 0-9';
            $results = Cycle::whereBetween('name', ['0','9'])
                ->orderBy('name', 'asc')
                ->simplePaginate($pagin)
                ->withQueryString();

            return view('front._generic.index', compact('initial', 'results'), $this->context);
        }
        else
        {
            $request->session()->flash('warning', 'Vous semblez vous être perdu dans un lieu dédié aux initiales, mais avec une initiale non constituée d\'une lettre unique ("'.$initial.'" ?!). Vous avez pris des risques. Pour le coup, vous êtes renvoyé directement vers l\'accueil de la zone series...');
            return redirect('series');
        }
    }

    /**
     * Pré-chargement des relations lues par la fiche série (évite une série de requêtes par titre)
     */
    private function loadFiche(Cycle $cycle): void
    {
        $cycle->load([
            'parent.parent',
            'subseries.subseries',
            'titles.authors',
            'titles.publications.publisher',
            'titles.publications.collections',
            'titles.variants.authors',
            'titles.variants.publications.publisher',
            'titles.variants.publications.collections',
        ]);
    }

    public function page(Request $request, $text)
    {
        if ($results=Cycle::firstWhere('slug', $text))
        {
            // /series/{slug}
            $this->loadFiche($results);
            $this->context['page'] = $results->name;
            $info = buildRecordInfo($this->context['filament'], $this->context['area'], $results);
            return view ('front._generic.fiche', compact('results', 'info'), $this->context);
        }
        else if ((strlen($text) == 1) && ctype_alpha($text))
        {
            // /series/{i}
            // Une caractère seul est passé  => on renvoit sur l'initiale
            $request->session()->flash('warning', 'L\'URL utilisée ("/series/'.$text.'")ne correspond pas à l\'URL des index ("/series/index/'.$text.'"), mais comme on est cool, on a un peu bossé pour vous rediriger sur ce qui semble le bon index.');
            return redirect("series/index/$text");
        }
        else
        {
            // recherche
            $pagin = 1000;
            $user = Auth::user();
            if ($user)
            {
                $pagin = $user->items_par_page;
            }
            // /series/{pattern}
            // Recherche de tous les series avec le pattern fourni
            $results = Cycle::where(function($query) use($text) {
                    $query->where ('name', 'like', '%' . $text .'%')
                        ->orWhere('alt_names', 'like', '%' . $text .'%');
                })
                ->orderBy('name', 'asc')
                ->simplePaginate($pagin)
                ->withQueryString();

            if ($results->isEmpty()) {
                // Aucun résultat, redirection vers l'accueil series
                $request->session()->flash('warning', 'Le nom ou l\'extrait de nom demandé ("' . $text . '") n\'est pas trouvé. Vous avez été redirigé sur l\'accueil de la zone series.');
                return redirect('series');
            }
            else if($results->count() == 1)
            {
                // Un résultat unique, on redirige gentiment vers lui avec un éventuel avertissement
                $results = $results[0];
                $this->loadFiche($results);
                if (strtolower($text) != strtolower($results->name)) {
                    $this->context['page'] = "/$text/ ⇒ $results->name";
                    $request->session()->flash('warning', 'Le nom demandé ("' . $text . '") n\'existe pas exactement sous cette forme. Mais comme chez BDFI on est cool, on a fouillé un peu et on vous a trouvé un résultat possible. Essayez quand même d\'indiquer un nom exact la prochaine fois, ou passez par le moteur de recherche.');
                }
                else {
                    $this->context['page'] = "$text";
                }
                $info = buildRecordInfo($this->context['filament'], $this->context['area'], $results);
                return view ('front._generic.fiche', compact('results', 'info'), $this->context);
            }
            else
            {
                // Résultats multiples, on propose une page de choix
                $this->context['page'] = "/$text/";
                $request->session()->flash('warning', 'La série ou l\'extrait de titre de série demandé ("' . $text . '") n\'existe pas de façon unique. Nous vous redirigeons vers une page de choix en espérant que vous y trouviez votre bonheur. Utilisez de préférence notre moteur de recherche ou les index.');
                // Page de choix sur base du pattern fourni
                $large = 'off';
                return view ('front._generic.choix', compact('text', 'results','large'), $this->context);
            }
        }
    }

}
