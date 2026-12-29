<?php

namespace Tests\Feature\Access;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use App\Livewire\AuthorSearchAndEdit;
use App\Livewire\BookImport;
use App\Livewire\BookImportAnalysis;
use App\Livewire\ProposalReview;
use App\Livewire\CollectionReorder;
use App\Livewire\ConverterContent;
use App\Livewire\ConverterFormat;
use App\Livewire\EventOccurrenceAdd;
use App\Livewire\PublicationSummaryEditor;
use App\Livewire\TitleSearchAndEdit;
use App\Livewire\TitleVariantsManager;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/**
 * Accès d'un membre connecté avec le rôle GUEST (Invité) : "mode découverte".
 *
 * Règles :
 *  - Zone user : oui.
 *  - Zone admin : voit les pages de menu (accueil, formulaires, outils, rapports),
 *    ouvre les formulaires et outils, consulte les rapports.
 *    Droits cumulatifs : l'invité a ceux du contributeur (propositions, convertisseurs).
 *    Mais aucune autre exécution : enregistrements, modification d'auteur,
 *    téléchargements et imports refusés.
 *  - Filament : consultation des tables (sauf utilisateurs), aucune création/modification/suppression.
 */
class GuestRoleAccessTest extends AccessTestCase
{
    /** Pages admin que l'invité doit pouvoir afficher */
    private const VISIBLE_ADMIN_PAGES = [
        // Menus
        '/admin',
        '/admin/formulaires',
        '/admin/outils',
        '/admin/rapports',
        // Formulaires (affichés, bouton d'enregistrement désactivé)
        '/admin/formulaires/ajout-auteur',
        '/admin/formulaires/modifier-auteur',
        '/admin/formulaires/ajout-editeur',
        '/admin/formulaires/ajout-collection',
        '/admin/formulaires/modifier-sommaire',
        '/admin/formulaires/modifier-oeuvre',
        '/admin/formulaires/ajout-publication',
        '/admin/formulaires/ajout-publication?statut=annonce',
        '/admin/formulaires/proposer-publication',
        '/admin/formulaires/mes-propositions',
        '/admin/formulaires/modifier-publication',
        '/admin/formulaires/verifier-publication',
        '/admin/formulaires/ajout-annee-prix',
        '/admin/formulaires/publications-proposees',
        '/admin/formulaires/programmes-echus',
        '/admin/formulaires/programmes-non-echus',
        '/admin/formulaires/gerer-variantes',
        '/admin/formulaires/fusionner-textes',
        '/admin/formulaires/ajout-evenement',
        '/admin/formulaires/ajout-annonce',
        // Outils (affichés, conversion désactivée)
        '/admin/outils/conversion-format',
        '/admin/outils/conversion-content',
        '/admin/outils/reordonner-collection',
        // Rapports
        '/admin/rapports/dates-bizarres',
        '/admin/rapports/dates-circa',
        '/admin/rapports/manque-date-naissance',
        '/admin/rapports/manque-date-deces',
        '/admin/rapports/etat-biographies-0',
        '/admin/rapports/manque-nationalite',
        '/admin/rapports/erreur-nationalite',
        '/admin/rapports/prix-2000',
        '/admin/rapports/anniversaires-fb-jour',
        '/admin/rapports/anniversaires-fb-semaine',
        '/admin/rapports/anniversaires-fb-mois',
        '/admin/historique-base',
        '/admin/suivi-enrichissement-base-v2',
        '/admin/rapports/erreurs-variantes',
        '/admin/rapports/variantes-manquantes',
        '/admin/rapports/doublons-textes',
        '/admin/rapports/publications-sans-contenu',
        '/admin/rapports/collections-mal-ordonnees',
        '/admin/rapports/collections-annees',
        '/admin/rapports/publications-dates-textes',
        '/admin/rapports/publications-types-contenus',
        '/admin/rapports/traducteurs-controle',
        '/admin/rapports/illustrateurs-ecritures',
        '/admin/rapports/evenements-a-completer',
    ];

    /** Requêtes admin qui doivent être refusées (exécutions) */
    private const DENIED_ADMIN_REQUESTS = [
        ['POST', '/admin/formulaires/ajout-auteur'],
        ['POST', '/admin/formulaires/ajout-editeur'],
        ['POST', '/admin/formulaires/ajout-collection'],
        ['POST', '/admin/formulaires/ajout-publication'],
        ['POST', '/admin/formulaires/programme-parution'],
        ['POST', '/admin/formulaires/ajout-annee-prix'],
        ['PUT',  '/admin/formulaires/programmes-echus'],
        ['PUT',  '/admin/formulaires/programmes-non-echus'],
        ['POST', '/admin/rapports/evenements-a-completer/clore'],
        ['POST', '/admin/rapports/publications-dates-textes/corriger-traduits'],
        ['POST', '/admin/rapports/publications-dates-textes/dater-texte'],
        ['POST', '/admin/rapports/illustrateurs-ecritures/corriger'],
        ['GET',  '/admin/telechargements'],
        ['GET',  '/admin/telechargements/Author'],
        ['GET',  '/admin/telechargements/User'],
        ['GET',  '/admin/outils/import'],
        ['GET',  '/admin/outils/import-analyse'],
        ['GET',  '/admin/outils/collection-v2beta'],
        ['GET',  '/admin/outils/recompter-auteurs'],
        ['GET',  '/admin/outils/rattacher-traducteurs'],
    ];

    /** Exécutions du contributeur, permises à l'invité (droits cumulatifs) */
    private const CONTRIBUTOR_ADMIN_REQUESTS = [
        ['POST', '/admin/formulaires/proposer-publication'],
        // Retrait : contrôle sur l'auteur de la proposition, pas sur le rôle
        ['POST', '/admin/formulaires/proposer-publication/1/retirer'],
    ];

    /** Routes admin volontairement non testées pour l'invité (avec la raison) */
    private const NOT_TESTED_ADMIN_ROUTES = [
        // Simple redirection vers ajout-publication?statut=annonce (page testée)
        ['GET', '/admin/formulaires/programme-parution'],
        // Télécharge le résultat d'une conversion gardé en session : rien sans conversion préalable
        ['GET', '/admin/outils/telecharge-format'],
        // Labs : essais divers, pas de règle définie pour l'invité
        ['GET', '/admin/labs'],
        ['GET', '/admin/labs/livres-3d'],
        ['GET', '/admin/labs/collections'],
        ['GET', '/admin/labs/collections/{slug}'],
    ];

    private User $guest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->guest = User::factory()->role(UserRole::GUEST)->create();
        $this->actingAs($this->guest);
    }

    // ----- Zone user -----

    public function test_guest_can_access_user_zone(): void
    {
        $this->assertZoneIsGranted('user');
    }

    // ----- Zone admin -----

    public function test_guest_can_display_admin_menus_forms_tools_and_reports(): void
    {
        $failures = [];
        foreach (self::VISIBLE_ADMIN_PAGES as $uri) {
            $status = $this->get($uri)->getStatusCode();
            if ($status !== 200) {
                $failures[] = "GET $uri -> $status";
            }
        }
        $this->assertSame([], $failures, "Pages admin non affichées pour un invité :\n" . implode("\n", $failures));
    }

    public function test_guest_sees_discovery_notice_on_forms(): void
    {
        $this->get('/admin/formulaires/ajout-auteur')
            ->assertSee('Mode découverte')
            ->assertSee('disabled', false);
    }

    public function test_guest_cannot_execute_admin_actions(): void
    {
        $failures = [];
        foreach (self::DENIED_ADMIN_REQUESTS as [$method, $uri]) {
            $response = $this->call($method, $uri);
            if (!$this->isDenied($response)) {
                $failures[] = "$method $uri -> " . $response->getStatusCode();
            }
        }
        $this->assertSame([], $failures, "Exécutions admin autorisées pour un invité :\n" . implode("\n", $failures));
    }

    public function test_guest_can_run_contributor_actions(): void
    {
        // Proposition : l'autorisation passe, la validation (formulaire vide) renvoie au formulaire
        $this->from('/admin/formulaires/proposer-publication')
            ->post('/admin/formulaires/proposer-publication')
            ->assertRedirect('/admin/formulaires/proposer-publication')
            ->assertSessionHasErrors();

        Livewire::test(ConverterFormat::class)->call('convert')->assertOk();

        // Sans contenu, la conversion échoue sur l'en-tête CSV : preuve que le contrôle de rôle est passé
        try {
            Livewire::test(ConverterContent::class)->call('convert')->assertOk();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->fail('Conversion de contenu refusée à un invité (' . $e->getStatusCode() . ')');
        } catch (\Exception $e) {
            $this->assertStringContainsString('En-tête CSV invalide', $e->getMessage());
        }
    }

    public function test_guest_cannot_run_livewire_actions(): void
    {
        Livewire::test(AuthorSearchAndEdit::class)->call('save')->assertForbidden();
        Livewire::test(TitleSearchAndEdit::class)->call('save')->assertForbidden();
        Livewire::test(PublicationSummaryEditor::class)->call('saveRows')->assertForbidden();
        Livewire::test(PublicationSummaryEditor::class)->call('createText')->assertForbidden();
        Livewire::test(EventOccurrenceAdd::class)->call('save')->assertForbidden();
        Livewire::test(ProposalReview::class)->set('selectedId', 1)->call('accept')->assertForbidden();
        Livewire::test(ProposalReview::class)->set('selectedId', 1)->call('reject')->assertForbidden();
        Livewire::test(CollectionReorder::class)->call('apply')->assertForbidden();
    }

    public function test_guest_cannot_change_title_variants(): void
    {
        $actions = [
            ['addVariant', [1]],
            ['detach',     [1]],
            ['promote',    [1]],
            ['setType',    [1, 'traduction']],
            ['normalize',  []],
        ];
        foreach ($actions as [$method, $args]) {
            Livewire::test(TitleVariantsManager::class)->call($method, ...$args)->assertForbidden();
        }
    }

    /**
     * Garde-fou : chaque route de la zone admin doit être classée dans l'une des listes
     * (pages visibles, requêtes refusées, ou routes non concernées). Une nouvelle route
     * (formulaire, rapport, action...) fait échouer ce test tant qu'elle n'y est pas ajoutée.
     */
    public function test_every_admin_route_is_classified(): void
    {
        $classified = collect(self::VISIBLE_ADMIN_PAGES)->map(fn ($uri) => ['GET', $uri])
            ->merge(self::DENIED_ADMIN_REQUESTS)
            ->merge(self::CONTRIBUTOR_ADMIN_REQUESTS)
            ->merge(self::NOT_TESTED_ADMIN_ROUTES)
            ->map(fn ($r) => [$r[0], strtok($r[1], '?')]);

        $missing = [];
        foreach (\Illuminate\Support\Facades\Route::getRoutes()->getRoutes() as $route) {
            $uri = $route->uri();
            if ($uri !== 'admin' && !str_starts_with($uri, 'admin/')) {
                continue;
            }
            // {param} => n'importe quel segment
            $pattern = '#^/' . preg_replace('/\\\\\{[^}]+\\\\\}/', '[^/]+', preg_quote($uri, '#')) . '$#';
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $found = $classified->contains(fn ($c) => $c[0] === $method && preg_match($pattern, $c[1]));
                if (!$found) {
                    $missing[] = "$method /$uri";
                }
            }
        }

        $this->assertSame([], $missing,
            "Routes admin non classées dans GuestRoleAccessTest (à ajouter à VISIBLE_ADMIN_PAGES, "
            . "DENIED_ADMIN_REQUESTS ou NOT_TESTED_ADMIN_ROUTES) :\n" . implode("\n", $missing));
    }

    public function test_guest_cannot_open_imports(): void
    {
        Livewire::test(BookImport::class)->assertForbidden();
        Livewire::test(BookImportAnalysis::class)->assertForbidden();
    }

    // ----- Filament -----

    public function test_guest_can_list_filament_tables_except_users(): void
    {
        $failures = [];
        foreach ($this->filamentResources() as $resource) {
            $expected = $resource === UserResource::class ? 403 : 200;
            $status = $this->get($resource::getUrl('index'))->getStatusCode();
            if ($status !== $expected) {
                $failures[] = class_basename($resource) . " index -> $status (attendu $expected)";
            }
        }
        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_guest_cannot_open_filament_create_pages(): void
    {
        $failures = [];
        foreach ($this->filamentResources() as $resource) {
            if (!$resource::hasPage('create')) {
                continue;
            }
            $status = $this->get($resource::getUrl('create'))->getStatusCode();
            if ($status !== 403) {
                $failures[] = class_basename($resource) . " create -> $status";
            }
        }
        $this->assertSame([], $failures, "Pages de création Filament accessibles à un invité :\n" . implode("\n", $failures));
    }

    /**
     * Droits Filament par enregistrement (policies) : vérifiés sur une instance vide
     * de chaque modèle, sans avoir à créer de données.
     */
    public function test_guest_has_read_only_rights_on_filament_records(): void
    {
        $failures = [];
        foreach ($this->filamentResources() as $resource) {
            $model = $resource::getModel();
            $record = new $model();
            $name = class_basename($resource);

            $canView = $resource !== UserResource::class;
            if ($resource::canView($record) !== $canView) {
                $failures[] = "$name : view " . ($canView ? 'refusé' : 'autorisé');
            }
            foreach (['canCreate' => [], 'canEdit' => [$record], 'canDelete' => [$record],
                      'canForceDelete' => [$record], 'canRestore' => [$record]] as $method => $args) {
                if ($resource::$method(...$args)) {
                    $failures[] = "$name : $method autorisé";
                }
            }
        }
        $this->assertSame([], $failures, "Droits Filament incorrects pour un invité :\n" . implode("\n", $failures));
    }

    // ----- Outils -----

    /** @return class-string<\Filament\Resources\Resource>[] */
    private function filamentResources(): array
    {
        return Filament::getPanel('admin')->getResources();
    }
}
