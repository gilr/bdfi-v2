<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AdminHistoryController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\AwardController;
use App\Http\Controllers\AwardWinnerController;
use App\Http\Controllers\CycleController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ReprintController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\TitleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LabCollectionController;
use App\Http\Controllers\TranslatorController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::middleware(['public.maintenance', 'public.visibility'])->group(function () {
    // Les routes publiques, consultables sauf maintenance en cours

    Route::get('/', [HomeController::class, 'index'])->name('welcome');

    Route::get('/symlinkstorage', function () {
        Artisan::call('storage:link');
    });

    // Zone Auteurs
    Route::get('/auteurs', [AuthorController::class, 'welcome'])->name('auteurs');
    Route::get('/auteurs/search/', [AuthorController::class, 'search'])->name('auteurs.search');
    Route::get('/auteurs/index/{i}', [AuthorController::class, 'index']);
    Route::get('/auteurs/pays/', [AuthorController::class, 'index_pays']);
    Route::get('/auteurs/pays/{name}', [AuthorController::class, 'pays']);          // TBD --> SLUG pays
    Route::get('/auteurs/{slug}', [AuthorController::class, 'page']);

    // Zone Traducteurs : mêmes fiches que les auteurs, dans leur propre zone (index, recherche, fil d'Ariane)
    Route::get('/traducteurs', [TranslatorController::class, 'welcome'])->name('traducteurs');
    Route::get('/traducteurs/search/', [TranslatorController::class, 'search'])->name('traducteurs.search');
    Route::get('/traducteurs/index/{i}', [TranslatorController::class, 'index']);
    Route::get('/traducteurs/{slug}', [TranslatorController::class, 'page']);

    // Zone convenstions, salons et autres évènements...
    // A revoir pour évènement générique, et édition particulière année X --> split table
    Route::get('/evenements', [EventController::class, 'welcome'])->name('evenements');
    Route::get('/evenements/search/', [EventController::class, 'search'])->name('evenements.search');
    Route::get('/evenements/index/{i}', [EventController::class, 'index']);       // --> Index évènement {initiale} (y compris 0 ou 9)
    Route::get('/evenements/{slug}', [EventController::class, 'page']);           // --> Page évènement avec slug
    // Route::get('/evenements/historique', ...);   --> Liste des évènements y compris passés --> après split table
    // TODO : En fait non -> devra être affiché directement sur la page évènement (sinon elle ne dit pas grand chose de plus)

    // Zone publications
    // Voir les create et store supplémentaires à Filament en zone admin
    Route::get('/publications', [PublicationController::class, 'welcome'])->name('publications');
    Route::get('/publications/search/', [PublicationController::class, 'search'])->name('publications.search');
    Route::get('/publications/index/{i}', [PublicationController::class, 'index']);   // --> Index publications {initiale} (y compris 0 ou 9)
    Route::get('/publications/{slug}', [PublicationController::class, 'page']);       // --> Page publi avec slug
    // Zone programmes
    Route::get('/programme', [PublicationController::class, 'programme'])->name('programme');

    // Zone retirages
    Route::middleware(['auth:sanctum', 'verified'])->group(function () {
        // Accès restreints de la zone admin :
        Route::middleware(['auth.bdfiadmin:guest'])->group(function () {
            Route::get('/retirages', [ReprintController::class, 'welcome'])->name('retirages');
            Route::get('/retirages/search/', [ReprintController::class, 'search'])->name('retirages.search');
            Route::get('/retirages/index/{i}', [ReprintController::class, 'index']);   // --> Index retirages {initiale} (y compris 0 ou 9)
            Route::get('/retirages/{slug}', [ReprintController::class, 'page']);       // --> Page retirage avec slug
        });
    });

    // Zone oeuvres (titres des textes)
    Route::get('/oeuvres', [TitleController::class, 'welcome'])->name('oeuvres');
    Route::get('/oeuvres/search/', [TitleController::class, 'search'])->name('oeuvres.search');
    Route::get('/oeuvres/index/{i}', [TitleController::class, 'index']);   // --> Index titres {initiale} (y compris 0 ou 9)
    Route::get('/oeuvres/{slug}', [TitleController::class, 'page']);       // --> Une page titre avec slug

    // Anciennes adresses des zones (ex-"ouvrages" et ex-"textes") : redirection permanente vers les nouvelles,
    // pour les liens extérieurs (forum, moteurs de recherche, favoris), paramètres de requête compris
    foreach (['ouvrages' => 'publications', 'textes' => 'oeuvres'] as $old => $new) {
        Route::get("/$old/{path?}", function (Request $request, ?string $path = null) use ($new) {
            $query = $request->getQueryString();
            return redirect('/' . $new . ($path !== null ? "/$path" : '') . ($query ? "?$query" : ''), 301);
        })->where('path', '.*');
    }

    // Zone cycles et séries
    Route::get('/series', [CycleController::class, 'welcome'])->name('series');
    Route::get('/series/search/', [CycleController::class, 'search'])->name('series.search');
    Route::get('/series/index/{i}', [CycleController::class, 'index']); // --> Index série {initiale} (y compris 0 ou 9)
    Route::get('/series/{slug}', [CycleController::class, 'page']);     // --> Page série avec slug

    // Zone collections
    // Voir les create et store supplémentaires à Filament en zone admin
    Route::get('/collections', [CollectionController::class, 'welcome'])->name('collections');
    // Version bêta seule :
    Route::get('/collections/v2beta', [CollectionController::class, 'v2beta'])->name('v2b7');

    Route::get('/collections/search/', [CollectionController::class, 'search'])->name('collections.search');
    Route::get('/collections/index/{i}', [CollectionController::class, 'index']);       // --> Index collections {initiale} (y compris 0 ou 9)
    Route::get('/collections/{slug}', [CollectionController::class, 'page']);           // --> Page collection avec slug
    // TBD route par défaut pour n'importe quoi d'autre sous "/collection" ?
    // Route::get('/collections/{*}', [CollectionController::class, 'welcome'])->name('collections');

    // Zone éditeurs
    // Voir les create et store supplémentaires à Filament en zone admin
    Route::get('/editeurs', [PublisherController::class, 'welcome'])->name('editeurs');
    Route::get('/editeurs/search/', [PublisherController::class, 'search'])->name('editeurs.search');
    Route::get('/editeurs/index/{i}', [PublisherController::class, 'index']);   // --> Index éditeurs {initiale} (y compris 0 ou 9)
    Route::get('/editeurs/{slug}', [PublisherController::class, 'page']);       // --> Page éditeur avec slug
    Route::get('/editeurs/{name}/hc', [PublisherController::class, 'hc']);      // --> Page des publications sans collection

    // Zone des récompenses
    Route::get('/prix', [AwardController::class, 'welcome'])->name('prix');
    Route::get('/prix/search/', [AwardController::class, 'search'])->name('prix.search');
    Route::get('/prix/{slug}', [AwardController::class, 'prix']);                   // Page prix avec slug
    Route::get('/prix/categorie/{id}', [AwardController::class, 'categorie']);      // TBD Page catégorie de prix avec slug
    Route::get('/prix/annee/{an}', [AwardController::class, 'annee']);              // Page des prix d'une année
    Route::get('/prix/genre/{name}', [AwardController::class, 'genre']);            // Page des prix d'un genre
    Route::get('/prix/type/{name}', [AwardController::class, 'type']);              // Page des prix d'un type (roman, nouvelle...)
    Route::get('/prix/pays/{name}', [AwardController::class, 'pays']);              // Page des prix d'un pays --> SLUG

    // Zone statistiques
    Route::get('/stats', [StatController::class, 'welcome'])->name('stats');
    Route::get('/stats/bdfi', [StatController::class, 'bdfi']);
    Route::get('/stats/production', [StatController::class, 'production']);
    // + accès restreints, voir plus bas

    // Zone infos du site
    Route::get('/site', [SiteController::class, 'welcome'])->name('site');
    Route::get('/site/news', [SiteController::class, 'news']);
    Route::get('/site/base', [SiteController::class, 'stats']);
    Route::get('/site/merci', [SiteController::class, 'thanks']);
    Route::get('/site/aides', [SiteController::class, 'help']);
    Route::get('/site/a-propos', [SiteController::class, 'about']);
    Route::get('/site/contact', [SiteController::class, 'contact']);
    Route::get('/site/faq', [SiteController::class, 'faq']);
    Route::get('/site/historique-v2', [SiteController::class, 'histov2']);
});

// Authentification
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    // Accès restreint aux utilisateurs connectés - Roles "user" et tout type d'admin (y compris "visitor")
    Route::middleware(['public.maintenance', 'public.visibility'])->group(function () {
        // ... Mais seulement si la partie publique n'est pas en maintenance // TO DO voir si 'admin' ou 'public'
        Route::get('/user', function () { return view('user/welcome'); })->name('user');
        Route::get('/user/preferences', function () { return view('user/preferences'); })->name('preferences.show');
        Route::post('/user/preferences', [UserController::class, 'storePreferences']);
        Route::get('/user/bibliotheque', function () { return view('user/bibliotheque'); })->name('user/bibliotheque');
        Route::get('/user/gestion-biblio', function () { return view('user/gestionbiblio'); });
        Route::get('/user/affiche-collection', function () { return view('user/affichecollection'); });
        Route::get('/user/mancoliste', function () { return view('user/mancoliste'); });
        Route::post('/user/ajouter-collection', [UserController::class, 'addBiblioCollection']);
        Route::post('/user/modifier-collection', [UserController::class, 'updateBiblioCollection']);
        Route::post('/user/retirer-collection', [UserController::class, 'removeBiblioCollection']);
        Route::post('/user/ajouter-publication', [UserController::class, 'addBiblioPublication']);
        Route::post('/user/retirer-publication', [UserController::class, 'removeBiblioPublication']);
        Route::post('/user/etat-publication', [UserController::class, 'toggleBiblioPublicationStatus']);

        // Zone statistiques accès restreint
        Route::get('/stats/analyse', [StatController::class, 'analyse']);
    });

    Route::middleware(['auth.bdfiadmin', 'admin.maintenance'])->group(function () {
        // Zone de contribution : accessible à tous les rôles admin, contributeur compris
        // (les restrictions fines sont au niveau des contrôleurs, policies et vues)
        // ... et si la partie admin n'est pas en maintenance
        Route::get('/admin', function () { return view('admin/welcome'); })->name('admin');
        Route::get('/admin/formulaires', function () { return view('admin/formulaires/index'); })->name('admin/formulaires');

        // Propositions
        Route::get('/admin/formulaires/proposer-publication', [ProposalController::class, 'create']);
        Route::post('/admin/formulaires/proposer-publication', [ProposalController::class, 'store']);
        Route::post('/admin/formulaires/proposer-publication/{id}/retirer', [ProposalController::class, 'withdraw']);
        Route::get('/admin/formulaires/mes-propositions', [ProposalController::class, 'mine']);

        // Rapports : listes d'éléments potentiellement erronés ou à compléter
        Route::get('/admin/rapports', [ReportController::class, 'index'])->name('admin/rapports');
        Route::get('/admin/rapports/dates-bizarres', [ReportController::class, 'getStrangeDates']);
        Route::get('/admin/rapports/dates-circa', [ReportController::class, 'getCircaDates']);
        Route::get('/admin/rapports/manque-date-naissance', [ReportController::class, 'getMissingBirthdates']);
        Route::get('/admin/rapports/manque-date-deces', [ReportController::class, 'getMissingDeathdates']);
        Route::get('/admin/rapports/etat-biographies-{i}', [ReportController::class, 'getBioStatus']);
        Route::get('/admin/rapports/manque-nationalite', [ReportController::class, 'getMissingCountries']);
        Route::get('/admin/rapports/erreur-nationalite', [ReportController::class, 'getCountryErrors']);
//        Route::get('/admin/rapports/manque-fiche', [ReportController::class, 'getMissingRecords']);
        Route::get('/admin/rapports/prix-{an}', [ReportController::class, 'getMissingAwards']);
        Route::get('/admin/rapports/erreurs-variantes', [ReportController::class, 'getVariantErrors']);
        Route::get('/admin/rapports/variantes-manquantes', [ReportController::class, 'getMissingVariants']);
        Route::get('/admin/rapports/doublons-textes', [ReportController::class, 'getTitleDuplicates']);
        Route::get('/admin/rapports/publications-sans-contenu', [ReportController::class, 'getPublicationsWithoutContent']);
        Route::get('/admin/rapports/publications-dates-textes', [ReportController::class, 'getPublicationTextDateErrors']);
        // Corrections : routes ouvertes, actions réservées aux membres (contrôle dans le contrôleur)
        Route::post('/admin/rapports/publications-dates-textes/corriger-traduits', [ReportController::class, 'fixTranslatedTitleDates']);
        Route::post('/admin/rapports/publications-dates-textes/dater-texte', [ReportController::class, 'fixUntranslatedTitleDate']);
        Route::get('/admin/rapports/publications-types-contenus', [ReportController::class, 'getPublicationContentTypeErrors']);
        Route::get('/admin/rapports/collections-annees', [ReportController::class, 'getCollectionYearErrors']);
        Route::get('/admin/rapports/traducteurs-controle', function () { return view('admin/rapports/traducteurs-controle'); });
        Route::get('/admin/rapports/illustrateurs-ecritures', [ReportController::class, 'getIllustratorSpellings']);
        Route::post('/admin/rapports/illustrateurs-ecritures/corriger', [ReportController::class, 'fixIllustratorSpelling']);
        Route::get('/admin/rapports/evenements-a-completer', [ReportController::class, 'getMissingEventOccurrences']);
        Route::post('/admin/rapports/evenements-a-completer/clore', [ReportController::class, 'closeEvent']);
        Route::get('/admin/rapports/anniversaires-fb-jour', [ReportController::class, 'getFbToday']);
        Route::get('/admin/rapports/anniversaires-fb-semaine', [ReportController::class, 'getFbWeek']);
        Route::get('/admin/rapports/anniversaires-fb-mois', [ReportController::class, 'getFbMonth']);

        // Historique de la base : contributeur et plus (champs privés et auteurs des modifications : membre et plus)
        Route::get('/admin/historique-base', [AdminHistoryController::class, 'index']);

        // Suivi des données V2 : contributeur et plus
        Route::get('/admin/suivi-enrichissement-base-v2', function () { return view('admin/suivi-enrichissement-base-v2'); });

        // Reste de la zone admin : invité et plus (refusé au contributeur)
        Route::middleware(['auth.bdfiadmin:guest'])->group(function () {
            // Rapport avec outil de ré-ordonnancement : invité et plus
            Route::get('/admin/rapports/collections-mal-ordonnees', [ReportController::class, 'getBadlyOrderedCollections']);

            // Create et store supplémentaires à Filament pour actions "rapides"
            Route::get('/admin/formulaires/ajout-auteur', [AuthorController::class, 'create']);
            Route::get('/admin/formulaires/modifier-auteur', function () { return view('admin/formulaires/modifier-auteur'); });
            Route::get('/admin/formulaires/gerer-variantes', function () { return view('admin/formulaires/gerer-variantes'); });
            Route::get('/admin/formulaires/fusionner-textes', function () { return view('admin/formulaires/fusionner-textes'); });
            Route::get('/admin/formulaires/ajout-evenement', function () { return view('admin/formulaires/ajout-evenement'); });
            Route::get('/admin/formulaires/ajout-annonce', function () { return view('admin/formulaires/ajout-annonce'); });
            Route::get('/admin/formulaires/ajout-editeur', [PublisherController::class, 'create']);
            Route::get('/admin/formulaires/ajout-collection', [CollectionController::class, 'create']);
            Route::get('/admin/formulaires/ajout-publication', [PublicationController::class, 'create']);
            Route::get('/admin/formulaires/modifier-sommaire', function () { return view('admin/formulaires/modifier-sommaire'); });
            Route::get('/admin/formulaires/modifier-oeuvre', function () { return view('admin/formulaires/modifier-oeuvre'); });
            Route::get('/admin/formulaires/modifier-publication', function () { return view('admin/formulaires/modifier-publication'); });
            Route::get('/admin/formulaires/verifier-publication', function () { return view('admin/formulaires/verifier-publication'); });
            Route::get('/admin/formulaires/programme-parution', [PublicationController::class, 'createFuture']);
            Route::get('/admin/formulaires/ajout-annee-prix', [AwardWinnerController::class, 'create']);

            // les ajouts sont des "store" classiques :
            Route::post('/admin/formulaires/ajout-auteur', [AuthorController::class, 'store']);
            Route::post('/admin/formulaires/ajout-editeur', [PublisherController::class, 'store']);
            Route::post('/admin/formulaires/ajout-collection', [CollectionController::class, 'store']);
            Route::post('/admin/formulaires/ajout-publication', [PublicationController::class, 'store']);
            Route::post('/admin/formulaires/programme-parution', [PublicationController::class, 'store']);
            Route::post('/admin/formulaires/ajout-annee-prix', [AwardWinnerController::class, 'store']);

            // Mais aussi les autres actions comme validation et confirmation
            Route::get('/admin/formulaires/publications-proposees', function () { return view('admin/formulaires/publications_proposees'); });
            Route::get('/admin/formulaires/programmes-echus', [PublicationController::class, 'indexExpiredFuture']);
            Route::get('/admin/formulaires/programmes-non-echus', [PublicationController::class, 'indexFuture']);

            // plus les put pour valider/confirmer unitairement...
            Route::put('/admin/formulaires/programmes-echus', [PublicationController::class, 'updateExpiredFuture']);
            Route::put('/admin/formulaires/programmes-non-echus', [PublicationController::class, 'updateFuture']);

            // Outils : conversions de formats, import de publications
            Route::get('/admin/outils', [ToolController::class, 'index'])->name('admin/outils');
            Route::get('/admin/outils/conversion-format', function () { return view('admin/outils/conversion-format'); });
            Route::get('/admin/outils/conversion-content', function () { return view('admin/outils/conversion-content'); });
            Route::get('/admin/outils/telecharge-format', [DownloadController::class, 'exportConvertedFormat'])->name('outils.download');
            Route::get('/admin/outils/import-analyse', function () { return view('admin/outils/import-analyse'); });
            Route::get('/admin/outils/import', function () { return view('admin/outils/import'); });
            Route::get('/admin/outils/reordonner-collection', function () { return view('admin/outils/reordonner-collection'); });
            Route::get('/admin/outils/collection-v2beta', function () { return view('admin/outils/collection-v2beta'); });
            Route::get('/admin/outils/recompter-auteurs', function () { return view('admin/outils/recompter-auteurs'); });
            Route::get('/admin/outils/rattacher-traducteurs', function () { return view('admin/outils/rattacher-traducteurs'); });
//            Route::get('/admin/outils/conversion-sommaire', [ToolController::class, 'getConvertContent']);

            // Labs : essais divers
            Route::get('/admin/labs', [ToolController::class, 'labIndex'])->name('admin/labs');
            Route::get('/admin/labs/livres-3d', [ToolController::class, 'labBooks3d']);
            Route::get('/admin/labs/collections', [LabCollectionController::class, 'index']);
            Route::get('/admin/labs/collections/{slug}', [LabCollectionController::class, 'page']);

            // Gestion des Téléchargement tables - générique multi-modèle
            Route::get('/admin/telechargements', [DownloadController::class, 'index']);
            Route::get('/admin/telechargements/{i}', [DownloadController::class, 'exportCSV']);
        });

    });
});
