<?php

namespace Tests\Feature;

use App\Bdfi\AuthorCounters;
use App\Bdfi\Translators\TranslatorEditor;
use App\Bdfi\Translators\TranslatorLinker;
use App\Enums\UserRole;
use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Filament\Resources\AuthorResource\Pages\ListAuthors;
use App\Filament\Resources\AuthorResource\RelationManagers\TranslationsRelationManager;
use App\Filament\Resources\TitleResource\Pages\CreateTitle;
use App\Filament\Resources\TitleResource\Pages\EditTitle;
use App\Filament\Resources\TitleResource\Pages\ViewTitle;
use App\Filament\Resources\TitleResource\RelationManagers\TranslatorsRelationManager;
use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Traducteurs, étape 9 : choix des personnes dans l'administration, libellé déduit */
class TranslatorEditorTest extends TestCase
{
    use RefreshDatabase;

    private Author $collon;
    private Author $girard;
    private Author $durastanti;

    protected function setUp(): void
    {
        parent::setUp();
        Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->collon = $this->author('Collon', 'Hélène');
        $this->girard = $this->author('Girard', 'Olivier');
        $this->durastanti = $this->author('Durastanti', 'Pierre-Paul');
    }

    private function author(string $name, string $firstName, ?string $nomBdfi = null): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'country_id' => Country::unknownId(),
            'nom_bdfi' => $nomBdfi ?? mb_strtoupper($name) . " $firstName", 'gender' => '?', 'quality' => 'vide', 'is_visible' => true]);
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

    public function test_label_and_links_follow_the_choices(): void
    {
        $title = $this->title();
        TranslatorEditor::save($title, [
            ['author_id' => $this->durastanti->id, 'stage' => 2],
            ['author_id' => $this->collon->id, 'stage' => 1],
            ['author_id' => $this->girard->id, 'stage' => '1'],
            ['author_id' => $this->girard->id, 'stage' => 1],   // en double : ignoré
        ]);

        $this->assertSame('COLLON Hélène & GIRARD Olivier + DURASTANTI Pierre-Paul', $title->fresh()->translators);
        $this->assertSame(["{$this->collon->id} 1.1", "{$this->girard->id} 1.2", "{$this->durastanti->id} 2.1"], $this->links($title));
        $this->assertSame(1, $this->collon->fresh()->translations_count);
        $this->assertStable();
        // Le changement de libellé est dans l'historique
        $this->assertDatabaseHas('revisions', ['revisionable_id' => $title->id, 'key' => 'translators']);

        TranslatorEditor::save($title, []);
        $this->assertNull($title->fresh()->translators);
        $this->assertSame([], $this->links($title));
        $this->assertSame(0, $this->collon->fresh()->translations_count);
    }

    public function test_unknown_and_unlinked_names_are_kept(): void
    {
        $title = $this->title('? & INCONNU Jean + COLLON Hélène');
        $entries = TranslatorEditor::entries($title);
        $this->assertSame([[null, null, 1], [null, 'INCONNU Jean', 1], [$this->collon->id, null, 2]], array_map('array_values', $entries));

        // Enregistrer sans rien changer ne change rien
        TranslatorEditor::save($title, $entries);
        $this->assertSame('? & INCONNU Jean + COLLON Hélène', $title->fresh()->translators);
        $this->assertSame(["{$this->collon->id} 2.1"], $this->links($title));

        // « ? » seul ; et une révision seule suppose un traducteur inconnu
        $this->assertCount(1, TranslatorEditor::entries($this->title('?')));
        TranslatorEditor::save($title, [['author_id' => $this->collon->id, 'stage' => 3]]);
        $this->assertSame('? + COLLON Hélène', $title->fresh()->translators);
        $this->assertStable();
    }

    public function test_chosen_homonym_is_not_replaced(): void
    {
        // Deux fiches de même nom : le libellé seul ne permet pas de choisir
        $first = $this->author('Martin', 'Jean');
        $second = $this->author('Martin', 'Jean');
        $title = $this->title();
        TranslatorEditor::save($title, [['author_id' => $second->id, 'stage' => 1]]);

        $this->assertSame(["{$second->id} 1.1"], $this->links($title));
        $this->assertStable();
        // Même après une modification du libellé dans un autre formulaire
        $title->fresh()->update(['translators' => 'COLLON Hélène & MARTIN Jean']);
        $this->assertSame(["{$this->collon->id} 1.1", "{$second->id} 1.2"], $this->links($title));
    }

    public function test_collective_name_is_refused(): void
    {
        $collective = $this->author('Odin', 'Dana & Eric');
        $title = $this->title('COLLON Hélène');
        try {
            TranslatorEditor::save($title, [['author_id' => $collective->id, 'stage' => 1]]);
            $this->fail('Nom collectif accepté');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('ODIN Dana & Eric', $e->getMessage());
        }
        $this->assertSame('COLLON Hélène', $title->fresh()->translators);
        $this->assertSame(["{$this->collon->id} 1.1"], $this->links($title));
    }

    public function test_renamed_person_is_renamed_in_labels(): void
    {
        $title = $this->title('COLLON Hélène & GIRARD Olivier');
        $written = $this->title('DURASTANTI P.-P.');
        $this->collon->update(['nom_bdfi' => 'COLLON-DUPONT Hélène']);

        $this->assertSame('COLLON-DUPONT Hélène & GIRARD Olivier', $title->fresh()->translators);
        $this->assertStable();
        // Une modification sans effet sur le nom ne touche pas aux libellés
        $this->durastanti->update(['birthplace' => 'Paris', 'first_name' => 'Pierre Paul']);
        $this->assertSame('DURASTANTI P.-P.', $written->fresh()->translators);
    }

    public function test_new_person_is_not_an_author_and_existing_one_is_reused(): void
    {
        [$new, $created] = TranslatorEditor::person('Le Berre', 'Frédéric');
        $this->assertTrue($created);
        $new = $new->fresh();
        $this->assertSame([false, 'LE BERRE Frédéric', 'frederic-le-berre'], [$new->is_author, $new->nom_bdfi, $new->slug]);

        [$same, $created] = TranslatorEditor::person('collon', 'Hélène');
        $this->assertFalse($created);
        $this->assertSame($this->collon->id, $same->id);
    }

    public function test_tab_edits_all_translators_at_once(): void
    {
        $title = $this->title('COLLON Hélène');
        Livewire::test(TranslatorsRelationManager::class, ['ownerRecord' => $title, 'pageClass' => EditTitle::class])
            ->assertSee('Collon, Hélène')
            ->assertSee('Libellé : COLLON Hélène')
            ->callTableAction('editTranslators', data: ['entries' => [
                ['author_id' => $this->collon->id, 'text' => null, 'stage' => 1],
                ['author_id' => $this->collon->id, 'text' => null, 'stage' => 2],
                ['author_id' => $this->girard->id, 'text' => null, 'stage' => 2],
            ]])
            ->assertHasNoTableActionErrors()
            ->assertDispatched('translators-updated')
            ->assertSee('Libellé : COLLON Hélène + COLLON Hélène', false)
            ->assertSee('Girard, Olivier')
            ->assertSee('Révision')
            ->assertSee('/filament/authors/' . $this->girard->id, false);
        $this->assertSame('COLLON Hélène + COLLON Hélène & GIRARD Olivier', $title->fresh()->translators);
    }

    public function test_tab_is_read_only_for_guests_and_on_the_view_page(): void
    {
        $title = $this->title('COLLON Hélène');
        Livewire::test(TranslatorsRelationManager::class, ['ownerRecord' => $title, 'pageClass' => ViewTitle::class])
            ->assertTableActionHidden('editTranslators');

        $this->actingAs(User::factory()->role(UserRole::GUEST)->create());
        Livewire::test(TranslatorsRelationManager::class, ['ownerRecord' => $title, 'pageClass' => EditTitle::class])
            ->assertTableActionHidden('editTranslators');
    }

    public function test_label_field_is_typed_at_creation_only(): void
    {
        $title = $this->title('COLLON Hélène');
        Livewire::test(EditTitle::class, ['record' => $title->getRouteKey()])
            ->assertFormFieldIsDisabled('translators')
            ->fillForm(['name' => 'Autre titre', 'translators' => 'PIRATE Jean'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Autre titre', 'COLLON Hélène'], [$title->fresh()->name, $title->fresh()->translators]);

        // Le libellé affiché suit l'onglet
        $page = Livewire::test(EditTitle::class, ['record' => $title->getRouteKey()]);
        TranslatorEditor::save($title->fresh(), [['author_id' => $this->girard->id, 'stage' => 1]]);
        $page->dispatch('translators-updated')->assertFormSet(['translators' => 'GIRARD Olivier']);

        Livewire::test(CreateTitle::class)->assertFormFieldIsEnabled('translators');
    }

    public function test_author_tab_lists_translations(): void
    {
        // Numéros d'oeuvre et de liaison décalés : l'auteur affiché est bien celui de l'oeuvre
        $this->title()->authors()->attach($this->author('Wagner', 'Roland C.')->id);
        $this->title()->authors()->attach($this->author('Autre', 'Paul')->id);
        $title = $this->title('COLLON Hélène + COLLON Hélène & GIRARD Olivier');
        $title->authors()->attach($this->author('Merritt', 'Abraham')->id);
        Livewire::test(TranslationsRelationManager::class, ['ownerRecord' => $this->collon, 'pageClass' => EditAuthor::class])
            ->assertCountTableRecords(2)
            ->assertSee('Merritt, Abraham')->assertDontSee('Wagner')->assertDontSee('Autre, Paul')
            ->assertSee('/filament/titles/' . $title->id, false)
            ->assertSee('Un texte')->assertSee('Traduction')->assertSee('Révision')
            ->assertTableActionDoesNotExist('attach')
            ->searchTable('Un')->assertCountTableRecords(2)
            ->sortTable('name')->assertSee('Un texte');
    }

    public function test_author_list_filter(): void
    {
        $this->title('COLLON Hélène & GIRARD Olivier');
        DB::table('authors')->where('id', $this->girard->id)->update(['is_author' => false]);

        $list = Livewire::test(ListAuthors::class);
        $list->filterTable('activity', 'authors')->assertCanSeeTableRecords([$this->collon, $this->durastanti])->assertCanNotSeeTableRecords([$this->girard]);
        $list->filterTable('activity', 'translators')->assertCanSeeTableRecords([$this->collon, $this->girard])->assertCanNotSeeTableRecords([$this->durastanti]);
        $list->filterTable('activity', 'translators_only')->assertCanSeeTableRecords([$this->girard])->assertCanNotSeeTableRecords([$this->collon]);
    }

    public function test_old_translators_resource_is_gone(): void
    {
        $this->get('/filament/translators')->assertNotFound();
    }
}
