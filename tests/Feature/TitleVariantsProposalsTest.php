<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\TitleVariantsManager;
use App\Models\Author;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Formulaire des variantes ouvert avec les autres textes d'un groupe du rapport des variantes manquantes */
class TitleVariantsProposalsTest extends TestCase
{
    use RefreshDatabase;

    private Author $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->author = Author::create(['name' => 'Weinbaum', 'first_name' => 'Stanley']);
    }

    private function title(string $name, array $extra = []): Title
    {
        $title = Title::create($extra + [
            'name' => $name, 'type' => 'shortstory', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
        $title->authors()->attach($this->author->id);

        return $title;
    }

    private function open(Title $title, array $proposed)
    {
        return Livewire::actingAs(User::factory()->role(UserRole::MEMBER)->create())
            ->withQueryParams(['titre' => $title->id, 'proposes' => implode(',', $proposed) . ',abc,999999'])
            ->test(TitleVariantsManager::class);
    }

    public function test_proposed_texts_can_be_attached_without_searching(): void
    {
        $first = $this->title('Une odyssée martienne', ['translators' => 'SOUBIE Robert']);
        $other = $this->title('Une odyssée martienne', ['translators' => 'JACKSON Françoise']);

        $this->open($first, [$first->id, $other->id])
            ->assertSet('proposed', [$other->id])                  // ni le texte ouvert, ni les numéros invalides
            ->assertSee('Textes proposés')
            ->assertSee('/admin/rapports/variantes-manquantes', false)
            ->set('addType', 'traduction')
            ->call('addVariant', $other->id)
            ->assertDontSee('Textes proposés');                     // rattaché : il fait partie de l'ensemble

        $other->refresh();
        $this->assertSame($first->id, (int) $other->parent_id);
        $this->assertSame('traduction', $other->getRawOriginal('variant_type'));
    }

    public function test_original_title_is_shown_after_the_original_date(): void
    {
        $first = $this->title('Une odyssée martienne', ['copyright' => '1934-07-00', 'title_vo' => 'A Martian Odyssey']);
        $other = $this->title('Sans date', ['title_vo' => 'Undated']);
        $french = $this->title('Texte français', ['copyright' => '1950-00-00']);

        $this->open($first, [$other->id, $french->id])
            ->assertSee('VO 1934-07-00 « A Martian Odyssey »')
            ->assertSee('VO « Undated »')
            ->assertSee('VO 1950-00-00')->assertDontSee('VO 1950-00-00 «');
    }

    public function test_a_text_of_another_set_is_shown_but_cannot_be_attached(): void
    {
        $first = $this->title('Le Cercle de zéro');
        $other = $this->title('Le Cercle de zéro');
        $this->title('Cercle de zéro', ['parent_id' => $other->id, 'variant_type' => 'titre']);

        $this->open($first, [$other->id])
            ->assertSee('a ses propres variantes')
            ->call('addVariant', $other->id)
            ->assertSee('appartient déjà à un autre ensemble');

        $this->assertNull($other->fresh()->parent_id);
    }

    public function test_choosing_another_text_forgets_the_proposals(): void
    {
        $first = $this->title('Au bord de l\'infini');
        $other = $this->title('Au bord de l\'infini');

        $this->open($first, [$other->id])
            ->call('close')
            ->assertSet('proposed', []);
    }
}
