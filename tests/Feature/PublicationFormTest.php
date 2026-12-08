<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\PublicationResource;
use App\Filament\Resources\PublicationResource\Pages\CreatePublication;
use App\Filament\Resources\PublicationResource\Pages\EditPublication;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Formulaire Filament des publications : date de parution, ISBN, imprimeur, 1ere édition */
class PublicationFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
    }

    private function publication(string $name, array $extra = []): Publication
    {
        return Publication::create($extra + [
            'status' => 'paru', 'name' => $name, 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    private function create(array $data)
    {
        return Livewire::test(CreatePublication::class)
            ->fillForm($data + [
                'name' => 'Nouvelle', 'type' => 'roman', 'status' => 'paru', 'support' => 'papier', 'format' => 'inconnu',
                'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            ])
            ->call('create');
    }

    public function test_parution_accepts_circa_and_quarter_but_not_garbage(): void
    {
        foreach (['1983-05-00', '1983-T2-00', '1890-circa', '-50-circa'] as $date) {
            Livewire::test(EditPublication::class, ['record' => $this->publication("P $date")->getRouteKey()])
                ->fillForm(['approximate_parution' => $date])
                ->call('save')
                ->assertHasNoFormErrors();
        }

        Livewire::test(EditPublication::class, ['record' => $this->publication('P bad')->getRouteKey()])
            ->fillForm(['approximate_parution' => '19..-00-00'])
            ->call('save')
            ->assertHasFormErrors(['approximate_parution' => 'regex']);
    }

    public function test_creation_defaults_isbn_to_unknown_and_allows_first_edition(): void
    {
        $first = $this->publication('Première');

        Livewire::test(CreatePublication::class)->assertFormSet(['isbn' => '?']);

        $this->create(['first_edition_id' => $first->id])->assertHasNoFormErrors();

        $this->assertSame($first->id, Publication::where('name', 'Nouvelle')->value('first_edition_id'));
    }

    public function test_printer_accepts_128_characters(): void
    {
        $this->create(['printer' => str_repeat('i', 128)])->assertHasNoFormErrors();
        $this->create(['printer' => str_repeat('i', 129)])->assertHasFormErrors(['printer' => 'max']);
    }

    public function test_first_edition_hint_links_to_the_publication(): void
    {
        $first = $this->publication('Première');
        $reed = $this->publication('Réédition', ['first_edition_id' => $first->id]);

        Livewire::test(EditPublication::class, ['record' => $reed->getRouteKey()])
            ->assertSee(PublicationResource::getUrl('view', ['record' => $first->id]), false);
    }
}
