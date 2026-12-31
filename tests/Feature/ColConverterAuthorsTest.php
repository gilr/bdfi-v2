<?php

namespace Tests\Feature;

use App\Bdfi\BookConverter\ColConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Conversion COL : crédits ignorés ("****" anonyme, "?", "--- (inconnu)" auteur non crédité) */
class ColConverterAuthorsTest extends TestCase
{
    /** Crédit brut d'un fichier COL => doit être ignoré (aucun auteur) */
    public static function ignoredCredits(): array
    {
        return [
            'anonyme (****)'        => ['****'],
            'inconnu (?)'           => ['?'],
            'auteur inconnu'        => ['--- (inconnu)'],
            'auteure inconnue'      => ['--- (inconnue)'],
            'tirets seuls'          => ['---'],
            'plus de tirets'        => ['----'],
            'sans espace'           => ['---(inconnu)'],
            'casse différente'      => ['--- (INCONNU)'],
        ];
    }

    #[DataProvider('ignoredCredits')]
    public function test_credit_is_ignored(string $credit): void
    {
        $converter = new ColConverter();
        $toAuthors = new \ReflectionMethod($converter, 'toAuthors');

        $this->assertSame([], $toAuthors->invoke($converter, [['credit' => $credit, 'role' => 'author']]));
    }

    public function test_real_name_with_a_dash_is_kept(): void
    {
        $converter = new ColConverter();
        $toAuthors = new \ReflectionMethod($converter, 'toAuthors');

        $authors = $toAuthors->invoke($converter, [['credit' => 'SAINT-EXUPÉRY Antoine', 'role' => 'author']]);
        $this->assertSame([['auteur_prenom' => 'Antoine', 'auteur_nom' => 'Saint-Exupéry', 'auteur_role' => 'author']], $authors);
    }
}
