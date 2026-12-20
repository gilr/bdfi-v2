<?php

namespace Tests\Unit;

use App\Bdfi\Translators\TranslatorLabel;
use PHPUnit\Framework\TestCase;

/** Découpage des libellés de traducteurs (champ texte titles.translators) */
class TranslatorLabelTest extends TestCase
{
    /** Noms retenus par étape : le nom complété s'il y en a un, sinon le nom tel qu'écrit */
    private function names(string $label): array
    {
        return array_map(
            fn ($stage) => array_map(fn ($name) => $name['inherited'] ?? $name['raw'], $stage),
            TranslatorLabel::parse($label)
        );
    }

    public function test_plus_separates_the_translation_from_its_revisions(): void
    {
        $this->assertSame(
            [['HILLING Simone', 'GOIMARD Jacques'], ['DURASTANTI Pierre-Paul']],
            $this->names('HILLING Simone & GOIMARD Jacques + DURASTANTI Pierre-Paul')
        );
        $this->assertSame(
            [['ROSENTHAL Mary'], ['DURASTANTI Pierre-Paul'], ['GIRARD Olivier']],
            $this->names('ROSENTHAL Mary + DURASTANTI Pierre-Paul + GIRARD Olivier')
        );
    }

    public function test_and_comma_and_ampersand_separate_collaborators(): void
    {
        $this->assertSame(
            [['PUGI Jean-Pierre'], ['DURASTANTI Pierre-Paul', 'GIRARD Olivier']],
            $this->names('PUGI Jean-Pierre + DURASTANTI Pierre-Paul et GIRARD Olivier')
        );
        $this->assertSame(
            ['DENIS Sylvie', 'VALERY Francis', 'Quarante-Deux'],
            array_column(TranslatorLabel::parse('DENIS Sylvie, VALERY Francis & Quarante-Deux')[0], 'raw')
        );
    }

    public function test_a_first_name_alone_takes_the_previous_surname(): void
    {
        $this->assertSame([['CIMENT Jeannine', 'CIMENT Michel']], $this->names('CIMENT Jeannine et Michel'));
        // Le nom tel qu'écrit reste disponible (un nom collectif peut exister tel quel)
        $this->assertSame('Quarante-Deux', TranslatorLabel::parse('VALERY Francis & Quarante-Deux')[0][1]['raw']);
        // Un nom de famille seul n'hérite pas
        $this->assertNull(TranslatorLabel::parse('DAVRAY Henry & KOZAKIEWICZ')[0][1]['inherited']);
    }

    public function test_unknown_translators_and_spacing(): void
    {
        $this->assertSame([], TranslatorLabel::parse('?'));
        $this->assertSame([], TranslatorLabel::parse('??'));
        $this->assertSame([], TranslatorLabel::parse(''));
        $stages = TranslatorLabel::parse('? et LOFFICIER Jean-Marc');
        $this->assertTrue($stages[0][0]['unknown']);
        $this->assertSame('LOFFICIER Jean-Marc', $stages[0][1]['raw']);
        $this->assertSame([['DURASTANTI Pierre-Paul'], ['GIRARD Olivier']], $this->names(' DURASTANTI  Pierre-Paul +GIRARD Olivier '));
        $this->assertSame([['CALIFANO Claude']], $this->names('CALIFANO Claude .'));
    }

    public function test_surname_detection(): void
    {
        $this->assertSame('DE LA FUENTE', TranslatorLabel::surname('DE LA FUENTE Pedro'));
        $this->assertSame('HéBERT', TranslatorLabel::surname('HéBERT Brigitte'));   // capitales accentuées mal converties
        $this->assertSame('McGREGOR', TranslatorLabel::surname('McGREGOR Charline'));
        $this->assertSame('POSTIF.', TranslatorLabel::surname('POSTIF. Louis'));
        $this->assertSame('DURASTANTI', TranslatorLabel::surname('DURASTANTI P.-P.'));
        $this->assertNull(TranslatorLabel::surname('Michel Pagel'));
        $this->assertNull(TranslatorLabel::surname('KOZAKIEWICZ'));
        $this->assertNull(TranslatorLabel::surname('Quarante-Deux'));
    }

    public function test_name_only(): void
    {
        $this->assertTrue(TranslatorLabel::isNameOnly('KOZAKIEWICZ'));
        $this->assertTrue(TranslatorLabel::isNameOnly('STUDIO MAKMA'));
        $this->assertTrue(TranslatorLabel::isNameOnly("L'ÉPAULE D'ORION"));
        $this->assertFalse(TranslatorLabel::isNameOnly('Catherine'));
        $this->assertFalse(TranslatorLabel::isNameOnly('HILLING Simone'));
    }

    public function test_initials(): void
    {
        $this->assertSame('PP', TranslatorLabel::initials('P.-P.'));
        $this->assertSame('PP', TranslatorLabel::initials('P.-P'));
        $this->assertSame('AJB', TranslatorLabel::initials('A.J.B.'));
        $this->assertSame('ECL', TranslatorLabel::initials('E. C. L.'));
        $this->assertNull(TranslatorLabel::initials('Pierre-Paul'));
        $this->assertNull(TranslatorLabel::initials('Henry D.'));
        $this->assertNull(TranslatorLabel::initials(str_repeat('A', 40) . 'b'));   // pas de retour arrière exponentiel
    }
}
