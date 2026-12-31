<?php

namespace Tests\Feature;

use App\Bdfi\Reports\PublicationTextDateErrors;
use App\Bdfi\Reports\VariantErrors;
use App\Bdfi\TitleFrenchDateFixer;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\TableOfContent;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Corrections proposées par le rapport des publications datées avant leurs textes */
class TitleFrenchDateFixerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/rapports/publications-dates-textes';

    /** Texte présent dans des publications aux dates données */
    private function title(string $name, ?string $copyright, ?string $fr, array $publicationDates, array $extra = []): Title
    {
        $title = Title::create($extra + [
            'name' => $name, 'type' => 'novel', 'variant_type' => 'premier', 'copyright' => $copyright, 'copyright_fr' => $fr,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
        foreach ($publicationDates as $date) {
            $publication = Publication::create([
                'status' => 'paru', 'name' => "{$name} {$date}", 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
                'approximate_parution' => $date, 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
                'isbn' => '?', 'is_verified' => false,
            ]);
            TableOfContent::create(['publication_id' => $publication->id, 'title_id' => $title->id, 'level' => 0, 'order' => 1]);
        }

        return $title;
    }

    private function login(UserRole $role): void
    {
        $this->actingAs(User::factory()->role($role)->create());
    }

    public function test_translated_titles_get_the_date_of_their_oldest_publication(): void
    {
        $several = $this->title('Plusieurs', '1950', '1990-06-00', ['1985-03-00', '1972-00-00', '1990-06-00'], ['translators' => 'DUPONT Jean']);
        $voOnly = $this->title('Titre VO seul', '1950', '1990-00-00', ['1980-05-00', '1980-00-00'], ['title_vo' => 'Original']);
        $fine = $this->title('Correct', '1950', '1960-00-00', ['1960-00-00', '1990-00-00'], ['title_vo' => 'Fine']);
        $untranslated = $this->title('Non traduit', '1990', '1990-00-00', ['1980-00-00']);
        $this->login(UserRole::MEMBER);

        $this->get(self::URL)->assertOk()->assertSee('Corriger les 2 texte(s)')->assertSee('Textes non traduits : 1 cas');
        $this->post(self::URL . '/corriger-traduits')->assertRedirect(self::URL)->assertSessionHas('status');

        $this->assertSame('1972-00-00', $several->fresh()->copyright_fr);
        $this->assertSame('1980-05-00', $voOnly->fresh()->copyright_fr);
        $this->assertSame('1960-00-00', $fine->fresh()->copyright_fr);
        $this->assertSame('1990-00-00', $untranslated->fresh()->copyright_fr);
        $this->assertSame('1950-00-00', $several->fresh()->copyright);
        $this->assertSame(['Non traduit'], collect(PublicationTextDateErrors::list())->pluck('title')->all());
        $this->assertDatabaseHas('revisions', ['revisionable_id' => $several->id, 'key' => 'copyright_fr',
            'old_value' => '1990-06-00', 'new_value' => '1972-00-00']);
    }

    public function test_doubtful_translated_titles_are_left_out_of_the_bulk_fix(): void
    {
        $vo = ['title_vo' => 'Original'];
        $beforeVo = $this->title('Avant VO', '1985', '1990-00-00', ['1980-00-00'], $vo);
        $copyrightOnly = $this->title('Copyright seul', '1985', null, ['1980-00-00'], $vo);
        $parent = $this->title('Parent', '1950', '1970-00-00', ['1970-00-00'], $vo);
        $variant = $this->title('Variante', '1950', '1990-00-00', ['1960-00-00'], $vo + ['parent_id' => $parent->id, 'variant_type' => 'traduction']);
        // Le parent est corrigé en même temps : la variante peut l'être aussi
        $parent2 = $this->title('Parent corrigé', '1950', '1970-00-00', ['1955-00-00'], $vo);
        $variant2 = $this->title('Variante corrigée', '1950', '1990-00-00', ['1960-00-00'], $vo + ['parent_id' => $parent2->id, 'variant_type' => 'traduction']);

        $plan = TitleFrenchDateFixer::plan();
        $this->assertEqualsCanonicalizing([$parent2->id, $variant2->id], array_keys($plan['dates']));
        $this->assertEqualsCanonicalizing([$beforeVo->id, $variant->id], array_keys($plan['skipped']));

        $this->assertSame(2, TitleFrenchDateFixer::fixTranslated());
        $this->assertSame('1990-00-00', $variant->fresh()->copyright_fr);
        $this->assertSame('1985-00-00', $copyrightOnly->fresh()->copyright);
        $this->assertNull(collect(VariantErrors::detect()['errors'])->flatten()->first(fn ($e) => str_contains($e, 'antérieure à celle du parent')));

        $this->login(UserRole::MEMBER);
        $this->get(self::URL)->assertOk()->assertSee('Non corrigé en bloc')->assertSee('copyright VO postérieur à la publication : 1 cas')
            ->assertDontSee('Corriger les');
    }

    public function test_untranslated_title_takes_both_dates_of_the_chosen_publication(): void
    {
        $title = $this->title('Non traduit', '1994', '1994-00-00', ['1993-11-00']);
        $other = $this->title('Autre', '1994', '1994-00-00', ['1993-12-00']);
        $translated = $this->title('Traduit', '1950', '1994-00-00', ['1993-12-00'], ['title_vo' => 'Original']);
        $publication = fn (Title $t) => $t->publications()->first()->id;
        $this->login(UserRole::MEMBER);

        $this->get(self::URL)->assertSee('dater le texte de 1993-11-00')
            ->assertSee("href=\"/publications/{$title->publications()->first()->slug}\" target=\"_blank\"", false)
            ->assertSee("href=\"/oeuvres/{$title->slug}\" target=\"_blank\"", false);
        $this->post(self::URL . '/dater-texte', ['title' => $title->id, 'publication' => $publication($title)])->assertSessionHas('status');

        $this->assertSame(['1993-11-00', '1993-00-00'], [$title->fresh()->copyright_fr, $title->fresh()->copyright]);
        $this->assertSame('1994-00-00', $other->fresh()->copyright_fr);

        // Déjà corrigé, publication d'un autre texte, texte traduit : refusés
        foreach ([[$title, $title], [$other, $title], [$translated, $translated]] as [$t, $p]) {
            $this->post(self::URL . '/dater-texte', ['title' => $t->id, 'publication' => $publication($p)])->assertSessionHas('error');
        }
        $this->assertSame('1994-00-00', $translated->fresh()->copyright_fr);
    }

    public function test_corrections_are_reserved_to_members(): void
    {
        $title = $this->title('Non traduit', '1994', '1994-00-00', ['1993-11-00']);
        $translated = $this->title('Traduit', '1950', '1994-00-00', ['1993-12-00'], ['title_vo' => 'Original']);

        foreach ([UserRole::PROPONENT, UserRole::GUEST] as $role) {
            $this->login($role);
            $this->get(self::URL)->assertOk();
            $this->post(self::URL . '/corriger-traduits')->assertForbidden();
            $this->post(self::URL . '/dater-texte', ['title' => $title->id, 'publication' => $title->publications()->first()->id])->assertForbidden();
        }

        $this->assertSame(['1994-00-00', '1994-00-00'], [$title->fresh()->copyright_fr, $translated->fresh()->copyright_fr]);
    }
}
