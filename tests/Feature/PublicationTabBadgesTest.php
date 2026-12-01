<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\PublicationResource\Pages\ViewPublication;
use App\Filament\Resources\PublicationResource\RelationManagers\AuthorsRelationManager;
use App\Filament\Resources\PublicationResource\RelationManagers\TitlesRelationManager;
use App\Models\Author;
use App\Models\Publication;
use App\Models\TableOfContent;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pastilles des onglets "Auteurs" et "Sommaire" de la fiche publication Filament */
class PublicationTabBadgesTest extends TestCase
{
    use RefreshDatabase;

    private function publication(): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => 'Silo', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_badges_are_red_or_orange_when_nothing_is_linked(): void
    {
        $p = $this->publication();

        $this->assertSame('0', TitlesRelationManager::getBadge($p, ViewPublication::class));
        $this->assertSame('danger', TitlesRelationManager::getBadgeColor($p, ViewPublication::class));
        $this->assertNotNull(TitlesRelationManager::getBadgeTooltip($p, ViewPublication::class));

        $this->assertSame('0', AuthorsRelationManager::getBadge($p, ViewPublication::class));
        $this->assertSame('warning', AuthorsRelationManager::getBadgeColor($p, ViewPublication::class));
    }

    public function test_badges_show_the_count_in_gray_once_linked(): void
    {
        $p = $this->publication();
        $author = Author::create(['name' => 'Howey', 'first_name' => 'Hugh']);
        $p->authors()->attach($author->id, ['role' => 'author']);
        $title = Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        TableOfContent::create(['publication_id' => $p->id, 'title_id' => $title->id, 'level' => 0, 'order' => 1]);

        $this->assertSame('1', TitlesRelationManager::getBadge($p, ViewPublication::class));
        $this->assertSame('gray', TitlesRelationManager::getBadgeColor($p, ViewPublication::class));
        $this->assertNull(TitlesRelationManager::getBadgeTooltip($p, ViewPublication::class));
        $this->assertSame('1', AuthorsRelationManager::getBadge($p, ViewPublication::class));
        $this->assertSame('gray', AuthorsRelationManager::getBadgeColor($p, ViewPublication::class));
    }

    public function test_filament_publication_page_displays_the_badges_on_the_tabs(): void
    {
        $p = $this->publication();
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());

        foreach (["/filament/publications/{$p->id}", "/filament/publications/{$p->id}/edit"] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Aucun contenu : le contenu principal est indispensable', false)
                ->assertSee('Aucun auteur (normal pour une anthologie ou une revue', false);
        }

        // Une fois le contenu lié, l'alerte disparaît
        $title = Title::create(['name' => 'Silo', 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        TableOfContent::create(['publication_id' => $p->id, 'title_id' => $title->id, 'level' => 0, 'order' => 1]);
        $this->get("/filament/publications/{$p->id}")->assertOk()->assertDontSee('Aucun contenu : le contenu principal est indispensable', false);
    }
}
