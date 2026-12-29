<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Pagination\LengthAwarePaginator;
use DB;
use App\Models\Award;
use App\Models\AwardCategory;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\Title;
use App\Models\Event;
use App\Enums\EventPeriodicity;
use App\Enums\TitleVariantType;
use App\Bdfi\Reports\AuthorDateErrors;
use App\Bdfi\Reports\CollectionsBadlyOrdered;
use App\Bdfi\Reports\CollectionYearErrors;
use App\Bdfi\Reports\IllustratorSpellings;
use App\Bdfi\Reports\PublicationContentTypeErrors;
use App\Bdfi\Reports\PublicationsWithoutContent;
use App\Bdfi\Reports\PublicationTextDateErrors;
use App\Bdfi\TitleFrenchDateFixer;
use App\Bdfi\TitleSimilarity;
use App\Bdfi\Reports\VariantErrors;
use App\Bdfi\VariantDates;
use App\Enums\QualityStatus;

class ReportController extends Controller
{

    public function index()
    {
        return view('admin.rapports.index');
    }

    /**
     * Respond to request get /reports/strange-dates
     *
     * @return \Illuminate\Http\Response
     */
    public function getCircaDates()
    {
        /*
         ...
         ... manque les dates valides syntaxiquement mais qui n'existent pas (callback sur checkdate php)
        */
        $year = date("Y") - 19;

        $auteurs = DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death, slug FROM authors WHERE
            (SUBSTR(birth_date,6,5) = 'circa' OR
            SUBSTR(date_death,6,5) = 'circa')
            AND deleted_at IS NULL
            ORDER BY birth_date");

        return view('admin/rapports/dates-circa', compact('auteurs'));
     }

    /**
     * Rapport des dates de naissance et de décès potentiellement erronées (les "circa" ont leur propre rapport) :
     * voir App\Bdfi\Reports\AuthorDateErrors (également compté dans les erreurs critiques de l'accueil admin)
     */
    public function getStrangeDates()
    {
        $auteurs = AuthorDateErrors::list();
        $lifespanMin = AuthorDateErrors::LIFESPAN_MIN;
        $lifespanMax = AuthorDateErrors::LIFESPAN_MAX;
        return view('admin/rapports/dates-bizarres', compact('auteurs', 'lifespanMin', 'lifespanMax'));
     }

    /**
     * Respond to request get /reports/missing-birthdates
     *
     * @return \Illuminate\Http\Response
     */
    public function getMissingBirthdates()
    {
        //echo "Route getMissingBirthdate1(), depuis /reports/missing-birthdates";
        /*
        Les auteurs d'année de naissance inconnue
        ... alors que l'année de décès est connue...
        */

        $auteurs = $this->paginateArray(
            DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death, slug FROM authors WHERE
                (SUBSTR(birth_date,1,4)='0000' OR birth_date IS NULL) AND
                SUBSTR(date_death,1,4)<>'0000'
                AND deleted_at IS NULL
                ORDER BY date_death"));

        return view('admin/rapports/manque-dates-naissance', compact('auteurs'));
    }

    /**
     * Respond to request get /reports/missing-deathdates
     *
     * @return \Illuminate\Http\Response
     */
    public function getMissingDeathdates()
    {
        /*
        Les auteurs d'année de décès inconnue
        ... et dont l'année de naissance est connue, et de plus de 90 ans (ce qui leur donne le droit d'être encore en vie :) ...
        */
        $auteurs = $this->paginateArray(
            DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death, slug FROM authors WHERE
                SUBSTR(date_death,1,4)='0000' AND
                SUBSTR(birth_date,1,4)<>'0000' AND
                CAST(SUBSTR(birth_date,1,4) AS UNSIGNED) < 1925
                AND deleted_at IS NULL
                ORDER BY birth_date"));

        return view('admin/rapports/manque-dates-deces', compact('auteurs'));
    }

    public function paginateArray($data, $perPage = 15)
    {
        $page = Paginator::resolveCurrentPage();
        $total = count($data);
        $results = array_slice($data, ($page - 1) * $perPage, $perPage);

        return new LengthAwarePaginator($results, $total, $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
        ]);
    }

    /**
     * Respond to request get /admin/rapports/manque-nationalite
     *
     * @return \Illuminate\Http\Response
     */
    public function getMissingCountries()
    {
        /*
        Les auteurs de pays inconnus
        */

        $auteurs = $this->paginateArray(
            DB::select ("
                SELECT id, nom_bdfi, name, first_name, is_pseudonym, birth_date, date_death, slug 
                FROM authors 
                WHERE (country_id=1 OR country_id IS NULL)
                AND deleted_at IS NULL
                AND is_author = 1
                "));

        return view('admin/rapports/manque-nationalite', compact('auteurs'));
    }

    /**
     * Respond to request get /admin/rapports/erreur-nationalite
     *
     * @return \Illuminate\Http\Response
     */
    public function getCountryErrors()
    {
        /*
        Les auteurs avec nation en double, ou pays2 mais pas pays principal
        */

        $auteurs = $this->paginateArray(
            DB::select("
                SELECT id, nom_bdfi, name, first_name, is_pseudonym, birth_date, date_death, slug, country_id, country2_id
                FROM authors
                WHERE country2_id <> 1
                AND deleted_at IS NULL
                AND country2_id IS NOT NULL
                AND (country_id = country2_id OR country_id = 1 OR country_id IS NULL)
            "));

        return view('admin/rapports/erreur-nationalite', compact('auteurs'));
    }

    /**
     * Respond to request get /reports/bio-status-0
     *
     * @return \Illuminate\Http\Response
     */
    public function getBioStatus($level)
    {
        /*
        Les bios d'un status donné
        */

        if ($level == 1) { $state = QualityStatus::EBAUCHE->value; }
        elseif ($level == 2) { $state = QualityStatus::MOYEN->value; }
        elseif ($level == 3) { $state = QualityStatus::ACCEPTABLE->value; }
        elseif ($level == 4) { $state = QualityStatus::TERMINE->value; }
        elseif ($level == 5) { $state = QualityStatus::VALIDE->value; }
        elseif ($level == 9) { $state = QualityStatus::A_REVOIR->value; }
        else {
            // Valeur par défaut ou si ($level == 0)
            $state = QualityStatus::VIDE->value;
        }

        $auteurs = $this->paginateArray(
            DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death, slug FROM authors WHERE quality='$state' AND is_author = 1"));

        return view('admin/rapports/etat-biographies', compact('auteurs', 'level'));
    }

    public function getMissingAwards($date)
    {
        /*
        Prix manquants... ou abandonnés
        */
        $active_awards = Award::where('year_end', '=' ,'')->get();
        $results = collect();
        foreach ($active_awards as $award) {
            $id = $award->id;
            $max = (array)DB::selectOne("SELECT MAX(year) FROM award_winners w, award_categories c WHERE w.award_category_id = c.id AND c.award_id = $id");
            $lastyear = $max[key($max)];
            if($lastyear <= $date) {
                $categories = AwardCategory::where('award_id', '=' ,"$id")->get();
                $results->push([$award, $lastyear, $categories]);
            }
        }

        return view('admin/rapports/manque-prix', compact('date', 'results'));
    }

    /**
     * Respond to request get /admin/rapports/erreurs-variantes
     * Textes dont le rattachement parent/variantes est incohérent (un seul parent, "premier" ou "virtuel",
     * toutes les variantes rattachées directement à lui).
     */
    public function getVariantErrors()
    {
        ['errors' => $errors, 'rank' => $rank] = VariantErrors::detect();

        $titles = Title::with('authors')->whereIn('id', array_keys($errors))->get()
            ->sort(fn ($a, $b) => [$rank[$a->id], $a->name] <=> [$rank[$b->id], $b->name])
            ->values();

        return view('admin/rapports/erreurs-variantes', compact('titles', 'errors'));
    }

    /**
     * Respond to request get /admin/rapports/variantes-manquantes
     * Variantes potentiellement manquantes (non critique) : homonymes non traduits, ou même titre VO,
     * d'un même auteur ou d'auteurs reliés par signature, non rattachés entre eux, qui diffèrent par le titre,
     * la signature ou la traduction (voir TitleSimilarity) ; à part, ceux dont seule la date VO diffère.
     */
    public function getMissingVariants()
    {
        $groups = TitleSimilarity::groups([TitleSimilarity::VARIANT, TitleSimilarity::VO_DATE]);
        $titles = Title::with('authors')->whereIn('id', collect($groups)->pluck('ids')->flatten())->get()->keyBy('id');

        // Chaque groupe : ses textes par date de parution française ; les groupes par titre de leur premier texte
        $groups = collect($groups)
            ->map(fn ($group) => $group + ['titles' => collect($group['ids'])->map(fn ($id) => $titles[$id])
                ->sortBy([['copyright_fr', 'asc'], ['id', 'asc']])->values()])
            ->sortBy(fn ($group) => TitleSimilarity::normalize($group['titles']->first()->name))
            ->values();
        [$voDate, $variants] = $groups->partition(fn ($group) => $group['categories'] === [TitleSimilarity::VO_DATE]);
        $variants = $variants->values();
        $voDate = $voDate->values();

        return view('admin/rapports/variantes-manquantes', compact('variants', 'voDate'));
    }

    /**
     * Respond to request get /admin/rapports/doublons-textes
     * Doublons de textes, certains ou probables (voir TitleSimilarity), à fusionner.
     */
    public function getTitleDuplicates()
    {
        $groups = TitleSimilarity::groups([TitleSimilarity::CERTAIN, TitleSimilarity::PROBABLE]);
        $titles = Title::with('authors')->whereIn('id', collect($groups)->pluck('ids')->flatten())->get()->keyBy('id');

        // Chaque groupe : ses textes par numéro (le plus ancien en base d'abord) ; les groupes par titre
        $groups = collect($groups)
            ->map(fn ($group) => $group + ['titles' => collect($group['ids'])->map(fn ($id) => $titles[$id])])
            ->sortBy(fn ($group) => TitleSimilarity::normalize($group['titles']->first()->name))
            ->values();
        [$certain, $probable] = $groups->partition(fn ($group) => $group['categories'] === [TitleSimilarity::CERTAIN]);
        $probable = $probable->values();
        $certain = $certain->values();

        return view('admin/rapports/doublons-textes', compact('certain', 'probable'));
    }

    /**
     * Respond to request get /admin/rapports/publications-dates-textes
     * Publications datées avant un texte qu'elles contiennent (voir PublicationTextDateErrors).
     */
    public function getPublicationTextDateErrors()
    {
        $rows = PublicationTextDateErrors::list();
        $plan = TitleFrenchDateFixer::plan($rows);
        $byKind = collect($rows)->groupBy('kind');

        return view('admin/rapports/publications-dates-textes', compact('rows', 'byKind', 'plan'));
    }

    /**
     * Respond to request post /admin/rapports/publications-dates-textes/corriger-traduits
     * Textes traduits : date française = celle de leur plus ancienne publication connue, en bloc.
     */
    public function fixTranslatedTitleDates()
    {
        abort_unless(auth()->user()?->hasMemberRole(), 403);

        $count = TitleFrenchDateFixer::fixTranslated();

        return redirect('/admin/rapports/publications-dates-textes')
            ->with('status', $count ? "Date de première parution française corrigée pour {$count} texte(s) traduit(s)." : 'Aucun texte à corriger.');
    }

    /**
     * Respond to request post /admin/rapports/publications-dates-textes/dater-texte
     * Texte non traduit : prend la date de la publication indiquée (date française et copyright).
     */
    public function fixUntranslatedTitleDate(Request $request)
    {
        abort_unless(auth()->user()?->hasMemberRole(), 403);

        $title = TitleFrenchDateFixer::fixUntranslated((int) $request->input('title'), (int) $request->input('publication'));
        $back = redirect('/admin/rapports/publications-dates-textes');

        return $title
            ? $back->with('status', "« {$title->name} » #{$title->id} : première parution {$title->copyright_fr}, copyright {$title->copyright}.")
            : $back->with('error', 'Ce cas ne figure plus dans le rapport : rien n\'a été modifié.');
    }

    /**
     * Respond to request get /admin/rapports/publications-types-contenus
     * Cohérence entre le type de publication et les textes de niveau 0 de son sommaire : erreurs (critiques) et
     * cas à examiner (voir PublicationContentTypeErrors).
     */
    public function getPublicationContentTypeErrors()
    {
        ['errors' => $errors, 'review' => $review] = PublicationContentTypeErrors::detect();

        return view('admin/rapports/publications-types-contenus', compact('errors', 'review'));
    }

    /**
     * Respond to request get /admin/rapports/publications-sans-contenu
     * Publications sans aucune ligne de sommaire (donc sans contenu principal) : critique, le contenu principal
     * est indispensable. Typiquement après une duplication Filament, qui ne recopie pas les liens vers les textes.
     */
    public function getPublicationsWithoutContent()
    {
        $publications = PublicationsWithoutContent::query()
            ->with(['publisher:id,name', 'authors:id,name,first_name'])
            ->orderBy('approximate_parution', 'desc')->orderBy('name')
            ->paginate(100);

        $announced = PublicationsWithoutContent::announcedQuery()
            ->with(['publisher:id,name', 'authors:id,name,first_name'])
            ->orderBy('approximate_parution')->orderBy('name')
            ->get();

        return view('admin/rapports/publications-sans-contenu', compact('publications', 'announced'));
    }

    /**
     * Rapport des collections dont les publications ne sont pas correctement ordonnées :
     * voir App\Bdfi\Reports\CollectionsBadlyOrdered.
     */
    public function getBadlyOrderedCollections()
    {
        $rows = CollectionsBadlyOrdered::list();

        $collections = Collection::whereIn('id', $rows->pluck('collection_id'))
            ->with('publisher:id,name')
            ->get()
            ->keyBy('id');

        return view('admin/rapports/collections-mal-ordonnees', compact('rows', 'collections'));
    }

    /**
     * Respond to request get /admin/rapports/collections-annees
     * Voir App\Bdfi\Reports\CollectionYearErrors.
     */
    public function getCollectionYearErrors()
    {
        return view('admin/rapports/collections-annees', ['rows' => CollectionYearErrors::list()]);
    }

    /**
     * Respond to request get /admin/rapports/illustrateurs-ecritures
     * Voir App\Bdfi\Reports\IllustratorSpellings.
     */
    public function getIllustratorSpellings()
    {
        return view('admin/rapports/illustrateurs-ecritures', [
            'report' => IllustratorSpellings::report(),
            'names' => Publication::pluck('name', 'id'),
        ]);
    }

    /**
     * Respond to request post /admin/rapports/illustrateurs-ecritures/corriger
     * Applique une des corrections proposées par le rapport ; réservé aux membres.
     */
    public function fixIllustratorSpelling(Request $request)
    {
        abort_unless(auth()->user()?->hasMemberRole(), 403);

        $fixed = IllustratorSpellings::fix((string) $request->input('correction'));

        return $fixed
            ? redirect("/admin/rapports/illustrateurs-ecritures#{$fixed['section']}")
                ->with('status', "« {$fixed['value']} » : {$fixed['count']} publication(s) modifiée(s).")
                ->with('section', $fixed['section'])
            : redirect('/admin/rapports/illustrateurs-ecritures')
                ->with('error', 'Ce cas ne figure plus dans le rapport : rien n\'a été modifié.');
    }

    /**
     * Respond to request get /admin/rapports/evenements-a-completer
     * Évènements toujours actifs (sans année de fin) dont la dernière occurrence est terminée depuis plus d'un
     * certain délai, à peu près la moitié de l'intervalle entre deux occurrences (5 mois pour un annuel) :
     * la suivante est peut-être annoncée, ou l'évènement a cessé.
     * Une périodicité inconnue ou irrégulière est traitée comme annuelle ; un évènement unique terminé
     * n'apparaît que pour être déclaré clos.
     */
    public function getMissingEventOccurrences()
    {
        $delays = [
            EventPeriodicity::BIENNAL->value => 11,
            EventPeriodicity::UNIQUE->value => 0,
        ];
        $defaultDelay = 5;

        $events = Event::with(['occurrences' => fn ($q) => $q->orderByDesc('start_date')])
            ->where(fn ($q) => $q->whereNull('year_end')->orWhere('year_end', ''))
            ->get();

        $rows = collect();
        foreach ($events as $event) {
            $last = $event->occurrences->first();
            $months = $delays[$event->periodicity?->value] ?? $defaultDelay;
            if ($last && $last->end_date->copy()->addMonths($months)->isFuture()) {
                continue;
            }
            $rows->push((object) ['event' => $event, 'last' => $last]);
        }

        // Sans occurrence en tête, puis de la plus récente (sans doute à ajouter) à la plus ancienne (sans doute close)
        $rows = $rows->sortByDesc(fn ($r) => $r->last?->end_date->format('Y-m-d') ?? '9999')->values();

        return view('admin/rapports/evenements-a-completer', compact('rows', 'defaultDelay'));
    }

    /**
     * Respond to request post /admin/rapports/evenements-a-completer/clore
     * Déclare l'évènement clos : année de fin = année de sa dernière occurrence.
     */
    public function closeEvent(Request $request)
    {
        abort_unless(auth()->user()?->hasMemberRole(), 403);

        $event = Event::with('occurrences')->findOrFail((int) $request->input('event'));
        $last = $event->occurrences->sortByDesc('start_date')->first();
        if (!$last) {
            return back()->with('error', "« {$event->name} » n'a aucune occurrence : année de fin à saisir dans sa fiche.");
        }

        $event->year_end = $last->start_date->format('Y');
        $event->save();

        return back()->with('status', "« {$event->name} » déclaré clos en {$event->year_end}.");
    }

    /**
     * Respond to request get /tools/FbToday
     */
    public function getFbToday()
    {
        $today = date("-m-d");

        $auteurs = DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE 
            SUBSTR(birth_date,5,6) = '$today'
            AND deleted_at IS NULL
            ORDER BY birth_date");

        $auteurs2 = DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE 
            SUBSTR(date_death,5,6) = '$today'
            AND deleted_at IS NULL
            ORDER BY date_death");

        $today = date("d/m");
        $format = "%e %B";
        if (strtoupper(substr(PHP_OS, 0, 3)) == 'WIN') {
            $format = preg_replace('#(?<!%)((?:%%)*)%e#', '\1%#d', $format);
        }
        setlocale (LC_TIME, "fr_FR.UTF8", "fr.UTF8", "fr_FR.UTF-8", "fr.UTF-8", "fr_FR", "french");
        $dateenclair = strftime ($format);

        return view('admin/rapports/anniversaires-fb-jour', compact('today', 'dateenclair', 'auteurs', 'auteurs2'));
    }

    /**
     * Respond to request get /tools/FbWeek
     *
     * @return \Illuminate\Http\Response
     */
    public function getFbWeek()
    {
        $data = array();
        for ($i=1; $i<8; $i++) {
            $day = date("-m-d", time() + $i * 24 * 60 * 60);
            $data[$i] = array();
            
            $data[$i]['day'] = $day;
            $data[$i]['auteurs'] = DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE 
                SUBSTR(birth_date,5,6) = '$day'
                AND deleted_at IS NULL
                ORDER BY birth_date");

            $data[$i]['auteurs2'] = DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE 
                SUBSTR(date_death,5,6) = '$day'
                AND deleted_at IS NULL
                ORDER BY date_death");

            $day = date("d/m", time() + $i * 24 * 60 * 60);
            $data[$i]['day'] = $day;
            $format = "%e %B";
            if (strtoupper(substr(PHP_OS, 0, 3)) == 'WIN') {
                $format = preg_replace('#(?<!%)((?:%%)*)%e#', '\1%#d', $format);
            }
            setlocale (LC_TIME, "fr_FR.UTF8", "fr.UTF8", "fr_FR.UTF-8", "fr.UTF-8", "fr_FR", "french");
            $data[$i]['dateenclair'] = strftime ($format, time() + $i * 24 * 60 * 60);
        }
        $today = date("d/m");
        return view('admin/rapports/anniversaires-fb-semaine', compact('today', 'data'));
    }

    /**
     * Respond to request get /tools/FbMonth
     *
     * @return \Illuminate\Http\Response
     */
    public function getFbMonth()
    {
        $data = array();
        for ($i=1; $i<28; $i++) {
            $day = date("-m-d", time() + $i * 24 * 60 * 60);
            $data[$i] = array();
            
            $data[$i]['day'] = $day;
            $data[$i]['auteurs'] = DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE 
                SUBSTR(birth_date,5,6) = '$day'
                AND deleted_at IS NULL
                ORDER BY birth_date");

            $data[$i]['auteurs2'] = DB::select ("SELECT id, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE 
                SUBSTR(date_death,5,6) = '$day'
                AND deleted_at IS NULL
                ORDER BY date_death");

            $day = date("d/m", time() + $i * 24 * 60 * 60);
            $data[$i]['day'] = $day;
            $format = "%e %B";
            if (strtoupper(substr(PHP_OS, 0, 3)) == 'WIN') {
                $format = preg_replace('#(?<!%)((?:%%)*)%e#', '\1%#d', $format);
            }
            setlocale (LC_TIME, "fr_FR.UTF8", "fr.UTF8", "fr_FR.UTF-8", "fr.UTF-8", "fr_FR", "french");
            $data[$i]['dateenclair'] = strftime ($format, time() + $i * 24 * 60 * 60);
        }
        $today = date("d/m");
        return view('admin/rapports/anniversaires-fb-mois', compact('today', 'data'));
    }
}
