<?php

namespace Tests\Feature;

use App\Bdfi\AuthorCounters;
use App\Bdfi\Translators\TranslatorEditor;
use App\Bdfi\Translators\TranslatorLinker;
use App\Enums\UserRole;
use App\Livewire\MainContentPicker;
use App\Livewire\PublicationSummaryEditor;
use App\Livewire\TitleSearchAndEdit;
use App\Models\Author;
use App\Models\Country;
use App\Models\Publication;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Traducteurs, étape 10 : choix des personnes dans les trois formulaires d'administration */
class TranslatorFormsTest extends TestCase
{
    use RefreshDatabase;

    private Author $collon;
    private Author $girard;

    protected function setUp(): void
    {
        parent::setUp();
        Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $this->collon = $this->author('Collon', 'Hélène');
        $this->girard = $this->author('Girard', 'Olivier');
    }

    private function author(string $name, string $firstName): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'country_id' => Country::unknownId(),
            'nom_bdfi' => mb_strtoupper($name) . " $firstName", 'gender' => '?', 'quality' => 'vide', 'is_visible' => true]);
    }

    private function title(?string $translators = null): Title
    {
        return Title::create([
            'name' => 'Un texte', 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $translators,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu', 'is_novelization' => 'non',
        ]);
    }

    /** @return string[] « fiche étape.rang » */
    private function links(Title $title): array
    {
        return DB::table('title_translator')->where('title_id', $title->id)->whereNull('deleted_at')
            ->orderBy('stage')->orderBy('order')->get()->map(fn ($l) => "$l->author_id $l->stage.$l->order")->all();
    }

    private function assertStable(): void
    {
        $plan = TranslatorLinker::plan();
        $this->assertSame([0, 0, 0], [count($plan['create']), count($plan['add']), count($plan['remove'])]);
        $this->assertSame([], AuthorCounters::differences());
    }

    private function editor(Title $title)
    {
        return Livewire::test(TitleSearchAndEdit::class)->call('selectTitle', $title->id);
    }

    // ------------------------------------------------------------------ Modification d'une œuvre

    public function test_title_form_picks_orders_and_saves_translators(): void
    {
        $title = $this->title('GIRARD Olivier');
        $this->editor($title)
            ->assertSee('Girard, Olivier')
            ->set('translatorStage', '2')
            ->call('pickTranslator', $this->girard->id)
            ->set('translatorStage', '1')
            ->set('translatorSearch', 'hélène coll')
            ->assertSee('Collon, Hélène')
            ->call('pickTranslator', $this->collon->id)
            ->assertSet('translatorSearch', '')
            ->assertSee('Libellé : GIRARD Olivier & COLLON Hélène + GIRARD Olivier')
            ->call('raiseTranslator', 1)
            ->call('save')->assertHasNoErrors();

        $this->assertSame('COLLON Hélène & GIRARD Olivier + GIRARD Olivier', $title->fresh()->translators);
        $this->assertSame(["{$this->collon->id} 1.1", "{$this->girard->id} 1.2", "{$this->girard->id} 2.1"], $this->links($title));
        $this->assertStable();
    }

    public function test_role_change_and_removal(): void
    {
        $title = $this->title('COLLON Hélène & GIRARD Olivier');
        $form = $this->editor($title)->set('translatorEntries.0.stage', '2');
        $this->assertSame([$this->girard->id, $this->collon->id], array_column($form->get('translatorEntries'), 'author_id'));
        $form->call('save')->assertHasNoErrors();
        $this->assertSame('GIRARD Olivier + COLLON Hélène', $title->fresh()->translators);

        $form->call('removeTranslator', 1)->call('removeTranslator', 0)->call('save')->assertHasNoErrors();
        $this->assertNull($title->fresh()->translators);
        $this->assertSame([], $this->links($title));
        $this->assertStable();
    }

    public function test_untouched_translators_are_left_as_they_are(): void
    {
        // Libellé non normalisé, et nom sans fiche
        $title = $this->title('COLLON Hélène et INCONNU Jean');
        $this->editor($title)->assertSee('INCONNU Jean')->assertSee('nom sans fiche')
            ->set('name', 'Autre titre')->call('save')->assertHasNoErrors();
        $this->assertSame(['Autre titre', 'COLLON Hélène et INCONNU Jean'], [$title->fresh()->name, $title->fresh()->translators]);

        // Modifiés, les autres noms sont gardés
        $this->editor($title)->call('addUnknownTranslator')->call('save')->assertHasNoErrors();
        $this->assertSame('COLLON Hélène & INCONNU Jean & ?', $title->fresh()->translators);
    }

    public function test_typed_but_unpicked_name_is_not_lost_silently(): void
    {
        $title = $this->title();
        $this->editor($title)->set('name', 'Autre titre')->set('translatorSearch', 'Collon')->call('save')
            ->assertHasErrors('translatorEntries')->assertSee('tapé mais pas ajouté');
        $this->editor($title)->set('newTranslatorLast', 'Collon')->call('save')->assertHasErrors('translatorEntries');
        $this->assertSame('Un texte', $title->fresh()->name);
    }

    public function test_new_translator_is_created_or_reused(): void
    {
        $title = $this->title();
        $this->editor($title)
            ->set('newTranslatorFirst', 'Frédéric')->set('newTranslatorLast', 'Le Berre')->call('createTranslator')
            ->assertSet('newTranslatorLast', '')
            ->set('newTranslatorFirst', 'Hélène')->set('newTranslatorLast', 'Collon')->call('createTranslator')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('LE BERRE Frédéric & COLLON Hélène', $title->fresh()->translators);
        $this->assertFalse(Author::where('name', 'Le Berre')->sole()->is_author);
        $this->assertSame(1, Author::where('name', 'Collon')->count());
        $this->assertStable();
    }

    public function test_collective_names_and_repeats_are_refused_at_once(): void
    {
        $collective = $this->author('Odin', 'Dana & Eric');
        $count = Author::count();
        $this->editor($this->title())
            ->call('pickTranslator', $collective->id)->assertSee('nom collectif')->assertSet('translatorEntries', [])
            ->set('newTranslatorFirst', 'Anne & Paul')->set('newTranslatorLast', 'Durand')->call('createTranslator')
            ->assertSee('une seule personne')->assertSet('translatorEntries', [])
            ->call('pickTranslator', $this->collon->id)
            ->call('pickTranslator', $this->collon->id)->assertSee('déjà dans la liste')
            ->assertCount('translatorEntries', 1);
        $this->assertSame($count, Author::count(), 'aucune fiche créée pour un nom refusé');
    }

    public function test_guest_cannot_create_a_translator(): void
    {
        $this->actingAs(User::factory()->role(UserRole::GUEST)->create());
        Livewire::test(MainContentPicker::class)->set('newTranslatorLast', 'Pirate')->call('createTranslator')->assertForbidden();
        $this->assertSame(0, Author::where('name', 'Pirate')->count());
    }

    // ------------------------------------------------------------------ Sommaire

    public function test_summary_creates_a_text_with_its_translators(): void
    {
        $homonym = $this->author('Collon', 'Hélène');   // le nom seul ne permet pas de choisir
        $publication = Publication::create([
            'status' => 'paru', 'name' => 'Silo', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
        $form = Livewire::test(PublicationSummaryEditor::class)->call('selectPublication', $publication->id)->call('startEditing')
            ->call('openNew')
            ->set('translatorSearch', 'Girard')->call('createText')->assertHasErrors('translatorEntries')
            ->call('pickTranslator', $homonym->id)
            ->set('translatorStage', '2')->call('pickTranslator', $this->girard->id)
            ->call('createText')->assertHasNoErrors()
            ->assertSet('translatorEntries', []);

        $title = Title::sole();
        $this->assertSame('COLLON Hélène + GIRARD Olivier', $title->translators);
        $this->assertSame(["{$homonym->id} 1.1", "{$this->girard->id} 2.1"], $this->links($title));
        $this->assertStable();

        // Le texte suivant commence sans traducteur
        $form->call('openNew')->call('pickTranslator', $this->girard->id)->call('closeNew')->call('openNew')
            ->assertSet('translatorEntries', []);
    }

    // ------------------------------------------------------------------ Création de publication

    private function post_(array $extra)
    {
        return $this->post('/admin/formulaires/ajout-publication', $extra + [
            'name' => 'Silo', 'type' => 'roman', 'support' => 'papier', 'format' => 'poche',
            'publication_status' => 'paru', 'approximate_parution' => '2020-05-00',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'author1_id' => $this->author('Howey', 'Hugh')->id, 'title_choice' => 'new', 'new_title_type' => 'novel',
        ]);
    }

    public function test_publication_form_creates_the_text_with_its_translators(): void
    {
        $this->post_(['new_title_translators' => [
            ['author_id' => (string) $this->girard->id, 'text' => '', 'stage' => '2'],
            ['author_id' => '', 'text' => '', 'stage' => '1'],
        ], 'new_title_translators_pending' => ['', null, '']])->assertSessionHasNoErrors();

        $title = Title::sole();
        $this->assertSame('? + GIRARD Olivier', $title->translators);
        $this->assertSame(["{$this->girard->id} 2.1"], $this->links($title));
        $this->assertStable();
    }

    public function test_publication_form_without_translator(): void
    {
        $this->post_([])->assertSessionHasNoErrors();
        $this->assertNull(Title::sole()->translators);
    }

    public function test_publication_form_refuses_bad_translators(): void
    {
        $collective = $this->author('Odin', 'Dana & Eric');
        $this->post_(['new_title_translators' => [['author_id' => $collective->id, 'stage' => 1]]])->assertSessionHasErrors('new_title_translators');
        $this->post_(['new_title_translators' => [['author_id' => 999999, 'stage' => 1]]])->assertSessionHasErrors('new_title_translators.0.author_id');
        $this->post_(['new_title_translators' => 'COLLON Hélène'])->assertSessionHasErrors('new_title_translators');
        $this->post_(['new_title_translators_pending' => ['Collon', '']])->assertSessionHasErrors('new_title_translators');
        $this->assertSame(0, Publication::count());
        $this->assertSame(0, Title::count());
    }

    public function test_publication_form_sends_fields_and_restores_them_after_an_error(): void
    {
        $picker = Livewire::test(MainContentPicker::class, ['oldChoice' => 'new', 'oldPublicationType' => 'roman', 'oldType' => 'novel',
            'oldTranslators' => [['author_id' => (string) $this->collon->id, 'text' => null, 'stage' => '1'], ['author_id' => null, 'text' => 'INCONNU Jean', 'stage' => '1']]]);
        $picker->assertSee('Collon, Hélène')->assertSee('INCONNU Jean')
            ->assertSeeHtml('name="new_title_translators[0][author_id]" value="' . $this->collon->id . '"')
            ->assertSeeHtml('name="new_title_translators[1][text]" value="INCONNU Jean"')
            ->assertSeeHtml('name="new_title_translators_pending[]"');

        // Et dans la page, après une saisie refusée
        $this->from('/admin/formulaires/ajout-publication?statut=paru')->followingRedirects()
            ->post_(['name' => '', 'new_title_translators' => [['author_id' => $this->collon->id, 'stage' => 1]]])
            ->assertOk()->assertSee('Collon, Hélène');
    }

    public function test_label_and_problem_helpers(): void
    {
        $entries = [['author_id' => $this->collon->id, 'stage' => 1]];
        $this->assertSame('COLLON Hélène', TranslatorEditor::label($entries));
        $this->assertNull(TranslatorEditor::problem($entries));
        $this->assertStringContainsString('512', TranslatorEditor::problem([['text' => str_repeat('A', 600), 'stage' => 1]]));
    }
}
