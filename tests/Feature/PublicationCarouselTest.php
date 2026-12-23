<?php

namespace Tests\Feature;

use App\Livewire\PublicationCarousel;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Tourniquet de couvertures de la page d'accueil */
class PublicationCarouselTest extends TestCase
{
    use RefreshDatabase;

    public function test_cover_opens_the_zoom_and_caption_links_to_the_publication(): void
    {
        $images = [
            ['url' => 'https://www.bdfi.info/couvs/a/a.jpg', 'caption' => "L'Aube", 'book' => 'l-aube'],
            ['url' => 'https://www.bdfi.info/couvs/b/b.jpg', 'caption' => 'Brume', 'book' => 'brume'],
        ];

        Livewire::test(PublicationCarousel::class, ['images' => $images])
            ->assertSeeHtml('cursor-zoom')->assertSeeHtml('openCarouselZoom($wire)')
            ->assertSeeHtml("href='/publications/l-aube'")
            ->assertDontSeeHtml('target="_blank"')
            ->call('nextImage')
            ->assertSeeHtml("href='/publications/brume'")
            ->assertDontSeeHtml('l-aube');
    }

    public function test_home_page_loads_the_zoom_script_and_styles(): void
    {
        Publication::create([
            'status' => 'paru', 'name' => 'Avec couverture', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2024-01-01', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false, 'cover_front' => 'couv_test',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('function openZoomedImage', false)->assertSee('.zoomed-wrapper {', false)
            ->assertSee("href='/publications/avec-couverture'", false);
    }
}
