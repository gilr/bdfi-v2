<?php

namespace Tests\Feature;

use App\Bdfi\Reports\CriticalReports;
use App\Bdfi\Reports\PublicationContentTypeErrors;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\TableOfContent;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rapport 3 : type de publication et textes de niveau 0, à deux niveaux (erreurs critiques, cas à examiner) */
class PublicationContentTypeErrorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CriticalReports::forget();
    }

    /** Publication du type donné, avec les textes [type de texte, niveau] au sommaire */
    private function publication(string $name, string $type, array $texts, string $status = 'paru'): Publication
    {
        $p = Publication::create([
            'status' => $status, 'name' => $name, 'type' => $type, 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
        foreach ($texts as $i => [$textType, $level]) {
            $title = Title::create(['name' => "$name texte $i", 'type' => $textType, 'variant_type' => 'premier',
                'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
            TableOfContent::create(['publication_id' => $p->id, 'title_id' => $title->id, 'level' => $level, 'order' => $i + 1]);
        }

        return $p;
    }

    private function names(array $rows): array
    {
        $names = array_map(fn ($r) => $r->publication, $rows);
        sort($names);

        return $names;
    }

    public function test_coherent_publications_are_not_reported(): void
    {
        $this->publication('Roman seul', 'roman', [['novel', 0]]);
        $this->publication('Roman avec paratextes', 'roman', [['preface', 0], ['novel', 0], ['postface', 0]]);
        $this->publication('Recueil', 'compilation', [['collection', 0], ['shortstory', 1], ['shortstory', 1]]);
        $this->publication('Recueil republié', 'compilation', [['collection', 0], ['article', 0]]);   // mot de l'éditeur à côté
        $this->publication('Omnibus', 'omnibus', [['omnibus', 0], ['novel', 1]]);
        $this->publication('Revue', 'periodique', [['magazine', 0], ['shortstory', 1]]);
        $this->publication('Nouvelle', 'fiction', [['shortstory', 0], ['preface', 0]]);
        $this->publication('Sans contenu', 'roman', []);                          // autre rapport
        $this->publication('Jamais paru', 'omnibus', [['novel', 0], ['novel', 0]], 'abandon');

        $result = PublicationContentTypeErrors::detect();

        $this->assertSame([], $result['errors']);
        $this->assertSame([], $result['review']);
    }

    public function test_critical_errors(): void
    {
        $this->publication('Recueil de roman', 'compilation', [['novel', 0]]);                     // type incompatible
        $this->publication('Roman conteneur', 'roman', [['collection', 0], ['novel', 1]]);          // conteneur dans un roman
        $this->publication('Omnibus double', 'omnibus', [['omnibus', 0], ['novel', 0]]);            // deux textes au niveau 0
        $this->publication('Revue en roman', 'periodique', [['novel', 0]]);                         // type du conteneur
        $this->publication('Sans niveau 0', 'roman', [['novel', 1]]);                               // aucun niveau 0

        $errors = PublicationContentTypeErrors::detect()['errors'];

        $this->assertSame(['Omnibus double', 'Recueil de roman', 'Revue en roman', 'Roman conteneur', 'Sans niveau 0'], $this->names($errors));
        $this->assertSame(5, PublicationContentTypeErrors::count());
    }

    public function test_extra_level_zero_texts_are_only_to_examine(): void
    {
        $this->publication('Roman et nouvelle', 'roman', [['novel', 0], ['shortstory', 0]]);

        $result = PublicationContentTypeErrors::detect();

        $this->assertSame([], $result['errors']);
        $this->assertSame(['Roman et nouvelle'], $this->names($result['review']));
        $this->assertStringContainsString('ni le contenu principal ni un paratexte', $result['review'][0]->problems[0]);
        $this->assertSame(0, PublicationContentTypeErrors::count(), 'non compté sur l\'accueil');
    }

    public function test_report_page_and_home_counter(): void
    {
        $this->publication('Recueil de roman', 'compilation', [['novel', 0]]);
        $this->publication('Roman et nouvelle', 'roman', [['novel', 0], ['shortstory', 0]]);
        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());

        $this->get('/admin/rapports/publications-types-contenus')
            ->assertOk()->assertSee('Recueil de roman')->assertSee('Roman et nouvelle')
            ->assertSee('Erreurs (1)')->assertSee('À examiner (1)');

        $counters = collect(CriticalReports::counters())->keyBy('url');
        $this->assertSame(1, $counters['/admin/rapports/publications-types-contenus']['count']);
    }
}
