<?php

namespace Tests\Feature;

use App\Bdfi\Reports\TranslatorLinkPreview as P;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Rapport à blanc du rattachement des traducteurs */
class TranslatorLinkPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function author(string $name, string $firstName, ?string $nomBdfi = null): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'nom_bdfi' => $nomBdfi]);
    }

    private function title(string $translators): Title
    {
        return Title::create([
            'name' => 'Texte ' . $translators, 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $translators,
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
    }

    /** @return array<string, array> nom retenu => ligne du rapport, pour un statut */
    private function rows(array $report, string $status): array
    {
        return collect($report['names'][$status])->keyBy('name')->all();
    }

    public function test_names_are_matched_created_or_flagged_without_writing(): void
    {
        $durastanti = $this->author('Durastanti', 'Pierre-Paul', 'DURASTANTI Pierre-Paul');
        $goimard = $this->author('Goimard', 'Jacques');   // sans nom_bdfi : trouvé par « NOM Prénom »
        $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $pagel = $this->author('Pagel', 'Michel', 'PAGEL Michel');

        $this->title('HILLING Simone & GOIMARD Jacques + DURASTANTI Pierre-Paul');
        $this->title('CIMENT Jeannine et Michel');
        $this->title('GARCIA Alexandre');
        $this->title('Michel Pagel');
        $this->title('DURASTANTI P.-P.');
        $this->title('Catherine');
        $this->title('CLARO');
        $this->title('?');
        $authorsBefore = DB::table('authors')->count();

        $report = P::build();

        $found = $this->rows($report, P::FOUND);
        $this->assertSame([$goimard->id], $found['GOIMARD Jacques']['ids']);
        $this->assertSame(1, $found['DURASTANTI Pierre-Paul']['revisions']);
        $this->assertSame(0, $found['DURASTANTI Pierre-Paul']['translations']);

        $create = $this->rows($report, P::CREATE);
        $this->assertArrayHasKey('HILLING Simone', $create);
        $this->assertSame(['Michel'], $create['CIMENT Michel']['inherited']);
        $this->assertSame(['nom seul'], $create['CLARO']['notes']);

        $this->assertCount(2, $this->rows($report, P::AMBIGUOUS)['GARCIA Alexandre']['ids']);

        $approx = $this->rows($report, P::APPROX);
        $this->assertSame([$pagel->id], $approx['Michel Pagel']['ids']);
        $this->assertSame(['écrit Prénom Nom'], $approx['Michel Pagel']['notes']);
        $this->assertSame([$durastanti->id], $approx['DURASTANTI P.-P.']['ids']);
        $this->assertSame(['prénom en initiales'], $approx['DURASTANTI P.-P.']['notes']);

        $this->assertArrayHasKey('Catherine', $this->rows($report, P::ILLEGIBLE));

        $this->assertSame(8, $report['titles']['labelled']);
        $this->assertSame(1, $report['titles']['unknown_only']);
        $this->assertSame(1, $report['titles']['with_revision']);
        $this->assertSame($authorsBefore, DB::table('authors')->count());   // rien d'écrit
    }

    public function test_nom_bdfi_wins_over_rebuilt_name(): void
    {
        $first = $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $second = $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre (Michel)');
        $this->title('GARCIA Alexandre');
        $this->title('GARCIA Alexandre (Michel)');

        $found = $this->rows(P::build(), P::FOUND);

        $this->assertSame([$first->id], $found['GARCIA Alexandre']['ids']);
        $this->assertSame([$second->id], $found['GARCIA Alexandre (Michel)']['ids']);
    }

    public function test_initials_matching_several_authors_make_a_new_one(): void
    {
        $this->author('Martin', 'Louis', 'MARTIN Louis');
        $this->author('Martin', 'Lucie', 'MARTIN Lucie');
        $this->title('MARTIN L.');

        $report = P::build();

        $this->assertSame([], $report['names'][P::AMBIGUOUS]);
        $create = $this->rows($report, P::CREATE);
        $this->assertSame([], $create['MARTIN L.']['ids']);
        $this->assertSame(['prénom en initiales, 2 fiches possibles'], $create['MARTIN L.']['notes']);
    }

    public function test_spellings_of_a_new_name_are_grouped_under_the_most_frequent(): void
    {
        $this->title('PUGI Jean-Pierre');
        $this->title('PUGI Jean-Pierre');
        $this->title('PUGI Jean-pierre');

        $create = $this->rows(P::build(), P::CREATE);

        $this->assertCount(1, $create);
        $this->assertSame(['PUGI Jean-Pierre', 'PUGI Jean-pierre'], $create['PUGI Jean-Pierre']['spellings']);
        $this->assertSame(3, $create['PUGI Jean-Pierre']['titles']);
    }

    public function test_report_page_is_displayed(): void
    {
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $this->title('CIMENT Jeannine et Michel');

        $this->get('/admin/rapports/traducteurs-rattachement')
            ->assertOk()
            ->assertSee('Rattachement des traducteurs, à blanc')
            ->assertSee('CIMENT Michel')
            ->assertSee('nom de famille repris');
    }
}
