<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Title;
use App\Http\Requests\UpdateTitleRequest;
use Illuminate\Support\Facades\Auth;

class TitleController extends Controller
{
    public $context = [
        'area'     => 'oeuvres',
        'title'    => 'Oeuvres, textes',
        'extended' => 'au titre vo et à la description',
        'icon'     => 'texte.png',
        'filament' => 'titles',
        'page'     => '',
        'digit'    => 1
    ];

    /**
     * Accueil de la zone
     */
    public function welcome()
    {
        $results = Title::orderBy('updated_at', 'desc')->limit(25)->get();
        return view('front._generic.welcome', compact('results'), $this->context);
    }

    public function fullPubs($result)
    {
        // TODO : Ici il faudrait query toutes les publications uniques liées au titre parent (si parent_id <> 0) et à ses variantes, ou (si parent_id = 0) au titre courant et à ses variantes
        // récupérer le parent_id
        // !!! Nota : pour l'instant fait en local dans la vue
        $parent_id = $result->parent_id;
        if ($parent_id == 0) {
            // TODO
        }
        else
        {
            // TODO
        }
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

        $results = Title::where(function($query) use($text, $large) {
            $query->where('name', 'like', '%' . $text .'%');

            if ($large === "on")
            {
                // recherche étendue
                $query->orWhere('title_vo', 'like', '%' . $text .'%');
                $query->orWhere('information', 'like', '%' . $text .'%');
                $query->orWhere('synopsis', 'like', '%' . $text .'%');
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
            $results = Title::where('name', 'like', $initial.'%')->orderBy('name', 'asc')->simplePaginate($pagin)->withQueryString();
            return view('front._generic.index', compact('initial', 'results'), $this->context);
        }
        else if ((strlen($initial) == 1) && ctype_digit($initial))
        {
            $this->context['page'] = 'Index 0-9';
            $results = Title::whereBetween('name', ['0','9'])->orderBy('name', 'asc')->simplePaginate($pagin)->withQueryString();
            return view('front._generic.index', compact('initial', 'results'), $this->context);
        }
        else
        {
            $request->session()->flash('warning', 'Vous semblez vous être perdu dans un lieu dédié aux initiales, mais avec une initiale non constituée d\'une lettre unique ("'.$initial.'" ?!). Vous avez pris des risques. Pour le coup, vous êtes renvoyé directement vers l\'accueil de la zone oeuvres...');
            return redirect('oeuvres');
        }
    }

    /** Texte conservé, si le slug est celui d'un texte supprimé par fusion (en suivant les fusions successives) */
    private function mergedTarget(string $slug): ?Title
    {
        $title = Title::onlyTrashed()->where('slug', $slug)->whereNotNull('merged_into_id')->first();
        for ($hops = 0; $title && $title->trashed() && $title->merged_into_id && $hops < 10; $hops++) {
            $title = Title::withTrashed()->find($title->merged_into_id);
        }

        return ($title && ! $title->trashed()) ? $title : null;
    }

    public function page(Request $request, $text)
    {
        if ($results=Title::with(['publications.authors', 'publications.collections', 'publications.publisher'])->firstWhere('slug', $text))
        {
            // /oeuvres/{slug}
            $this->context['page'] = $results->name;
            $info = buildRecordInfo($this->context['filament'], $this->context['area'], $results);
            return view ('front._generic.fiche', compact('results', 'info'), $this->context);
        }
        else if ($merged = $this->mergedTarget($text))
        {
            // Texte supprimé par fusion de doublons : redirection permanente vers le texte conservé
            return redirect("oeuvres/{$merged->slug}", 301);
        }
        else if ((strlen($text) == 1) && ctype_alpha($text))
        {
            // /oeuvres/{i}
            // Une caractère seul est passé  => on renvoit sur l'initiale
            $request->session()->flash('warning', 'L\'URL utilisée ("/oeuvres/'.$text.'")ne correspond pas à l\'URL des index ("/oeuvres/index/'.$text.'"), mais comme on est sympa, on a travaillé pour vous rediriger sur l\'index adéquat. Hop.');
            return redirect("oeuvres/index/$text");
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

            // /oeuvres/{pattern}
            // Recherche de toutes les oeuvres avec le pattern fourni
            $results = Title::where(function($query) use($text) {
                $query->where ('name', 'like', '%' . $text .'%');
            })->orderBy('name', 'asc')->simplePaginate($pagin)->withQueryString();

            if ($results->count() == 0) {
                // Aucun résultat, redirection vers l'accueil oeuvres
                $request->session()->flash('warning', 'Le nom ou l\'extrait de nom demandé ("' . $text . '") n\'est pas trouvé. Vous avez été redirigé sur l\'accueil de la zone oeuvres.');
                return redirect('oeuvres');
            }
            else if($results->count() == 1)
            {
                // Un résultat unique, on redirige gentiment vers lui avec un éventuel avertissement
                $results = $results[0];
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
                $request->session()->flash('warning', 'Le nom ou l\'extrait de nom demandé ("' . $text . '") n\'existe pas de façon unique. Nous vous redirigeons vers une page de choix en espérant que vous y trouviez votre bonheur. Utilisez de préférence notre moteur de recherche.');

                // Page de choix sur base du pattern fourni
                $large = 'off';
                return view ('front._generic.choix', compact('text', 'results', 'large'), $this->context);
            }
        }
    }
}
