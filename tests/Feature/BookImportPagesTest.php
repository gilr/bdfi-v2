<?php

namespace Tests\Feature;

use App\Bdfi\BookConverter\ColConverter;
use App\Bdfi\Import\BookImporter;
use App\Bdfi\Import\BookPages;
use App\Bdfi\Import\BookValidator;
use App\Bdfi\Import\ImportOptions;
use App\Bdfi\Import\WebInteractor;
use App\Models\Publication;
use App\Models\Publisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Import : nombres de pages (DPI, DPU, PTO, "240 pages"), que l'ouvrage soit vérifié ou non */
class BookImportPagesTest extends TestCase
{
    use RefreshDatabase;

    /** Ligne d'informations d'un fichier COL => [pages_dpi, pages_dpu, pagination] */
    public static function infoLines(): array
    {
        return [
            'DPU'                   => ['Poche - DPU 240 - IMPRIM Bussière', ['', '240', '']],
            'PTO'                   => ['Poche - PTO 240 - IMPRIM Bussière', ['', '', '240']],
            'DPI'                   => ['Poche - DPI 240 - IMPRIM Bussière', ['240', '', '']],
            'les trois'             => ['Poche - DPI 236 - DPU 233 - PTO 240', ['236', '233', '240']],
            'PTO et pages'          => ['Poche - PTO 240 - 236 pages', ['236', '', '240']],
            'DPI et pages'          => ['Poche - DPI 230 - 242 pages', ['230', '', '242']],
            'pages puis DPI'        => ['Poche - 242 pages - DPI 230', ['230', '', '242']],
            'pages seules'          => ['Poche - 240 pages', ['240', '', '']],
            'DPU et pages'          => ['Poche - DPU 233 - 240 pages', ['240', '233', '']],
            'DPI, PTO et pages'     => ['Poche - DPI 236 - PTO 240 - 250 pages', ['236', '', '240']],
            'pages non entières'    => ['Poche - xiv + 256 pages', ['', '', 'xiv + 256']],
            'inconnu'               => ['Poche - ? pages', ['', '', '']],
            'sans autre mot-clé'    => ['GF - 145x215 - DPI 240', ['240', '', '']],
        ];
    }

    #[DataProvider('infoLines')]
    public function test_col_info_line(string $line, array $expected): void
    {
        $converter = new ColConverter();
        $parse = fn (string $l) => (new \ReflectionMethod($converter, 'parseInfos'))->invoke($converter, $l);
        $isInfo = new \ReflectionMethod($converter, 'isInfoComment');

        // Même résultat pour un ouvrage vérifié
        foreach (["!--- $line", "!--- CHRISTIAN - $line", "!--- $line - GILLES"] as $l) {
            $this->assertTrue($isInfo->invoke($converter, $l), $l);
            $infos = $parse($l);
            $this->assertSame($expected, array_values(BookPages::resolve($infos['dpi'], $infos['dpu'], $infos['pto'], $infos['pages'])), $l);
        }
    }

    private function book(array $extra): array
    {
        $authors = [['auteur_prenom' => 'Stephen', 'auteur_nom' => 'King', 'auteur_role' => 'author']];

        return $extra + [
            'editeur' => 'Denoël', 'collection' => '', 'auteurs' => $authors, 'titre' => 'Cujo', 'isbn' => '2-226-01487-X', 'status' => 'paru',
            'approximate_parution' => '1982-05-00', 'support' => 'papier', 'format' => 'gf', 'type_ouvrage' => 'roman', 'est_genre' => 'oui',
            'sommaire' => [['titre' => 'Cujo', 'auteurs' => $authors, 'titre_vo' => 'Cujo', 'copyright' => '1981', 'type_texte' => 'novel',
                'traducteurs' => '', 'est_genre' => 'oui']],
        ];
    }

    private function import(array $book): Publication
    {
        \App\Models\Country::create(['name' => '?', 'nationality' => '?', 'code' => '??', 'internal_order' => 1]);
        Publisher::create(['name' => 'Denoël', 'year_start' => 1930, 'type' => 'editeur', 'country_id' => null, 'quality' => 'vide']);
        \App\Models\Author::create(['name' => 'King', 'first_name' => 'Stephen', 'nom_bdfi' => 'KING Stephen',
            'is_visible' => true, 'is_pseudonym' => false, 'quality' => 'vide']);
        (new BookImporter(new ImportOptions(dryRun: false, stepByStep: false, bookByBook: false), new WebInteractor()))->run([$book]);

        return Publication::sole();
    }

    public function test_the_three_values_are_imported_for_a_verified_book(): void
    {
        $publication = $this->import($this->book(['pages_dpi' => '236', 'pages_dpu' => '233', 'pagination' => 'iv + 240', 'est_verifie' => 'oui']));

        $this->assertTrue((bool) $publication->is_verified);
        $this->assertSame(['236', '233', 'iv + 240'], [$publication->pages_dpi, $publication->pages_dpu, $publication->pagination]);
    }

    public function test_the_approximate_pages_of_an_old_json_file_go_to_pages_dpi(): void
    {
        $publication = $this->import($this->book(['approximate_pages' => '320']));

        $this->assertSame('320', $publication->pages_dpi);
        $this->assertNull($publication->pages_dpu);
        $this->assertNull($publication->pagination);
    }

    public function test_dpi_and_dpu_must_be_whole_numbers(): void
    {
        $errors = (new BookValidator())->validate([$this->book(['pages_dpi' => '24O', 'pages_dpu' => '240', 'pagination' => 'iv + 240'])]);

        $this->assertSame(['pages_dpi'], array_column($errors[1], 'attribute'));
    }
}
