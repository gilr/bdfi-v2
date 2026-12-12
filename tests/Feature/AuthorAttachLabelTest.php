<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Filament\Resources\AuthorResource\RelationManagers\ReferencesRelationManager;
use App\Filament\Resources\AuthorResource\RelationManagers\SignaturesRelationManager;
use App\Filament\Resources\TitleResource\Pages\EditTitle;
use App\Filament\Resources\TitleResource\RelationManagers\AuthorsRelationManager;
use App\Models\Author;
use App\Models\Title;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Listes de choix "attacher un auteur" : nom et prénom, recherche par l'un ou l'autre */
class AuthorAttachLabelTest extends TestCase
{
    use RefreshDatabase;

    private function searchResults(string $manager, $owner, string $page, string $term): array
    {
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $component = Livewire::test($manager, ['ownerRecord' => $owner, 'pageClass' => $page])->mountTableAction('attach');
        $select = collect($component->instance()->getMountedTableActionForm()->getFlatComponents(withHidden: true))
            ->first(fn ($c) => $c instanceof Select && $c->getName() === 'recordId');

        return array_values($select->getSearchResults($term));
    }

    public function test_titles_attach_list_shows_type_and_copyright_to_tell_homonyms_apart(): void
    {
        $author = Author::create(['name' => 'Dupont', 'first_name' => 'Jean']);
        Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier', 'copyright' => '2011-00-00',
            'title_vo' => 'Wool', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        Title::create(['name' => 'Silo', 'type' => 'shortstory', 'variant_type' => 'premier', 'copyright' => '1999-00-00',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);

        $results = $this->searchResults(\App\Filament\Resources\AuthorResource\RelationManagers\TitlesRelationManager::class, $author, EditAuthor::class, 'Silo');

        $this->assertCount(2, $results);
        $this->assertNotSame($results[0], $results[1]);
        $this->assertStringContainsString('2011-00-00 Wool', implode('|', $results));
        // La recherche porte aussi sur le titre original
        $this->assertCount(1, $this->searchResults(\App\Filament\Resources\AuthorResource\RelationManagers\TitlesRelationManager::class, $author, EditAuthor::class, 'Wool'));
    }

    public function test_attach_lists_show_first_and_last_names(): void
    {
        $owner = Author::create(['name' => 'Dupont', 'first_name' => 'Jean']);
        Author::create(['name' => 'Martin', 'first_name' => 'Paul']);
        Author::create(['name' => 'Martin', 'first_name' => 'Anne']);
        $title = Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);

        foreach ([[ReferencesRelationManager::class, $owner, EditAuthor::class],
                  [SignaturesRelationManager::class, $owner, EditAuthor::class],
                  [AuthorsRelationManager::class, $title, EditTitle::class]] as [$manager, $record, $page]) {
            $results = $this->searchResults($manager, $record, $page, 'Martin');
            sort($results);
            $this->assertSame(['Martin Anne', 'Martin Paul'], $results, $manager);

            // La recherche porte aussi sur le prénom
            $this->assertSame(['Martin Anne'], $this->searchResults($manager, $record, $page, 'Anne'), $manager);
        }
    }
}
