<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\CollectionResource\Pages\EditCollection;
use App\Filament\Resources\CollectionResource\RelationManagers\PublicationsRelationManager;
use App\Filament\Resources\PublicationResource;
use App\Livewire\PublicationSearchAndEdit;
use App\Models\Collection;
use App\Models\Publication;
use App\Models\User;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Form;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/** Publications : champ "number" (numéro chez l'éditeur) et nombre de pages approximatif (pages_dpi) ou relevé */
class PublicationNumberAndPagesTest extends TestCase
{
    use RefreshDatabase;

    private function publication(array $extra = []): Publication
    {
        return Publication::create($extra + [
            'status' => 'paru', 'name' => 'Silo', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_the_table_has_number_and_no_more_approximate_pages(): void
    {
        $this->assertTrue(Schema::hasColumn('publications', 'number'));
        $this->assertFalse(Schema::hasColumn('publications', 'approximate_pages'));

        $this->assertSame('54bis', $this->publication(['number' => '54bis'])->fresh()->number);
        $this->assertNull($this->publication(['name' => 'Autre'])->fresh()->number);
    }

    public function test_number_and_pages_are_in_the_general_tab_after_the_isbn_and_the_approx_tab_is_gone(): void
    {
        $tabs = collect(PublicationResource::formTabs());
        $labels = $tabs->map(fn ($t) => $t->getLabel())->all();
        $this->assertNotContains('Infos "approx"', $labels);

        $general = $tabs->first(fn ($t) => $t->getLabel() === 'Général');
        $names = collect($general->getChildComponents())
            ->filter(fn ($c) => $c instanceof Field)->map->getName()->values();
        $isbn = $names->search('isbn');
        $this->assertSame('number', $names[$isbn + 1]);
        $this->assertSame('pages_dpi', $names[$isbn + 2]);

        $others = $tabs->reject(fn ($t) => $t->getLabel() === 'Général')
            ->flatMap(fn ($t) => $t->getChildComponents())
            ->filter(fn ($c) => $c instanceof Field)->map->getName();
        // Répété dans "Infos livre" (même valeur en base), pour les cas où le livre est entre les mains
        $this->assertContains('pages_dpi', $others->all());
        $this->assertContains('pagination', $others->all());
        $this->assertContains('approximate_price', $others->all());
    }

    public function test_the_edit_form_saves_the_number_and_the_approximate_pages(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $publication = $this->publication();

        Livewire::test(PublicationSearchAndEdit::class)
            ->call('selectPublication', $publication->id)
            ->assertSet('pagination_is_exact', false)
            ->set('number', '54bis')
            ->assertSeeHtml('wire:model="pages_dpi"')
            ->set('pages_dpi', '320')
            ->call('save')
            ->assertHasNoErrors();

        $publication->refresh();
        $this->assertSame('54bis', $publication->number);
        $this->assertSame('320', $publication->pages_dpi);
        $this->assertNull($publication->pagination);
    }

    public function test_the_pages_of_a_verified_publication_are_locked_in_the_edit_form(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $publication = $this->publication(['pages_dpi' => '270', 'is_verified' => true]);

        Livewire::test(PublicationSearchAndEdit::class)
            ->call('selectPublication', $publication->id)
            ->assertSet('pagination_is_exact', true)
            ->set('pages_dpi', '999')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('270', $publication->fresh()->pages_dpi);
    }

    public function test_effective_pages_are_not_overwritten_by_the_approximate_edit(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $publication = $this->publication(['pagination' => 'xiv + 256', 'pages_dpi' => '270', 'pages_dpu' => '268']);

        Livewire::test(PublicationSearchAndEdit::class)
            ->call('selectPublication', $publication->id)
            ->assertSet('pagination_is_exact', true)
            ->set('pages_dpi', '999')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('xiv + 256', $publication->fresh()->pagination);
        $this->assertSame('270', $publication->fresh()->pages_dpi);
    }

    public function test_the_collection_tab_still_shows_the_collection_number_not_the_publication_number(): void
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $collection = Collection::create(['name' => 'Thriller', 'shortname' => 'Thriller', 'year_start' => 1990, 'type' => 'collection',
            'periodicity' => 'n-a', 'support' => 'papier', 'quality' => 'vide']);
        $publication = $this->publication(['number' => 'PUB-9']);
        $collection->publications()->attach($publication->id, ['order' => 1, 'number' => '14']);

        $component = Livewire::test(PublicationsRelationManager::class, ['ownerRecord' => $collection, 'pageClass' => EditCollection::class])
            ->assertCanSeeTableRecords([$publication])
            ->assertTableColumnStateSet('number', '14', record: $publication->getKey());

        // Modifier numéros : le formulaire reprend le numéro du lien, pas celui de la publication
        $component->mountTableAction('edit', $publication)->assertTableActionDataSet(['order' => 1, 'number' => '14']);
        $component->callTableAction('edit', $publication, data: ['order' => 2, 'number' => '15'])->assertHasNoTableActionErrors();
        $this->assertSame('15', $collection->publications()->first()->pivot->number);
        $this->assertSame('PUB-9', $publication->fresh()->number);
    }
}
