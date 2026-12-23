<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AuthorSearchAndEdit;
use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Choix ® traducteur seul ¯ dans les formulaires de fiche auteur */
class TranslatorOnlyFormTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();
        $this->country = Country::create(['name' => 'France', 'nationality' => 'fr', 'code' => 'FR', 'internal_order' => 1]);
        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create());
    }

    private function author(bool $withTitle): Author
    {
        $author = Author::create(['name' => 'Aagil', 'first_name' => 'Claude', 'country_id' => $this->country->id, 'gender' => 'H',
            'is_visible' => true, 'is_pseudonym' => false, 'quality' => 'vide', 'birth_date' => '0000-00-00', 'date_death' => '0000-00-00']);
        if ($withTitle) {
            $title = Title::create(['name' => 'Texte', 'type' => 'novel', 'variant_type' => 'premier', 'is_genre' => 'oui',
                'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
            $author->titles()->attach($title->id);
        }

        return $author->fresh();
    }

    private function create(array $extra): Author
    {
        $this->post('/admin/formulaires/ajout-auteur', $extra + ['name' => 'Aagil', 'first_name' => 'Claude',
            'country_id' => $this->country->id, 'gender' => 'H'])->assertSessionHasNoErrors();

        return Author::where('name', 'Aagil')->sole();
    }

    public function test_creation_form_can_create_a_translator_only(): void
    {
        $this->assertFalse($this->create(['translator_only' => '1'])->is_author);
    }

    public function test_creation_form_creates_an_author_by_default(): void
    {
        $this->assertTrue($this->create([])->is_author);
    }

    public function test_edit_form_changes_the_choice_unless_the_person_has_a_work(): void
    {
        foreach ([[false, false], [true, true]] as [$withTitle, $expected]) {
            $author = $this->author($withTitle);
            Livewire::test(AuthorSearchAndEdit::class)->call('selectAuthor', $author->id)
                ->assertSet('translator_only', false)->set('translator_only', true)->call('save')->assertHasNoErrors();
            $this->assertSame($expected, $author->fresh()->is_author);
        }
    }

    public function test_filament_toggle_is_locked_once_the_person_has_a_work(): void
    {
        Livewire::test(EditAuthor::class, ['record' => $this->author(false)->getRouteKey()])->assertFormFieldIsEnabled('is_author');
        Livewire::test(EditAuthor::class, ['record' => $this->author(true)->getRouteKey()])->assertFormFieldIsDisabled('is_author');
    }
}
