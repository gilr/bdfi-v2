<?php

namespace Tests\Feature;

use App\Bdfi\Translators\TranslatorLabel;
use App\Bdfi\Translators\TranslatorLinker;
use App\Bdfi\Translators\TranslatorMatcher;
use App\Bdfi\Translators\TranslatorResolver as R;
use App\Models\Author;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Fiche auteur correspondant à un nom de traducteur : règles de reconnaissance */
class TranslatorResolverTest extends TestCase
{
    use RefreshDatabase;

    private function author(string $name, string $firstName, ?string $nomBdfi = null): Author
    {
        return Author::create(['name' => $name, 'first_name' => $firstName, 'nom_bdfi' => $nomBdfi]);
    }

    /** Résultat pour le dernier nom d'un libellé : statut, nom retenu, ids des fiches, remarque */
    private function resolve(string $label): array
    {
        $names = array_merge(...TranslatorLabel::parse($label));

        return (new R(new TranslatorMatcher()))->resolve(end($names));
    }

    public function test_names_are_matched_created_or_flagged_without_writing(): void
    {
        $durastanti = $this->author('Durastanti', 'Pierre-Paul', 'DURASTANTI Pierre-Paul');
        $goimard = $this->author('Goimard', 'Jacques');   // sans nom_bdfi : trouvé par « NOM Prénom »
        $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $pagel = $this->author('Pagel', 'Michel', 'PAGEL Michel');
        $authorsBefore = DB::table('authors')->count();

        $this->assertSame([R::FOUND, 'GOIMARD Jacques', [$goimard->id]], array_slice($this->resolve('GOIMARD Jacques'), 0, 3));
        $this->assertSame([R::FOUND, [$durastanti->id]], [$this->resolve('X Y + DURASTANTI Pierre-Paul')[0], $this->resolve('DURASTANTI Pierre-Paul')[2]]);

        $this->assertSame(R::CREATE, $this->resolve('HILLING Simone')[0]);
        $this->assertSame([R::CREATE, 'CIMENT Michel'], array_slice($this->resolve('CIMENT Jeannine et Michel'), 0, 2));
        $this->assertSame([R::CREATE, 'CLARO', [], 'nom seul'], $this->resolve('CLARO'));

        $this->assertSame(R::AMBIGUOUS, $this->resolve('GARCIA Alexandre')[0]);
        $this->assertCount(2, $this->resolve('GARCIA Alexandre')[2]);

        [$status, , $ids, $note] = $this->resolve('Michel Pagel');
        $this->assertSame([R::APPROX, [$pagel->id], 'écrit Prénom Nom'], [$status, $ids, $note]);
        [$status, , $ids, $note] = $this->resolve('DURASTANTI P.-P.');
        $this->assertSame([R::APPROX, [$durastanti->id], 'prénom en initiales'], [$status, $ids, $note]);

        $this->assertSame(R::ILLEGIBLE, $this->resolve('Catherine')[0]);
        $this->assertSame($authorsBefore, DB::table('authors')->count());   // rien d'écrit
    }

    public function test_nom_bdfi_wins_over_rebuilt_name(): void
    {
        $first = $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre');
        $second = $this->author('Garcia', 'Alexandre', 'GARCIA Alexandre (Michel)');

        $this->assertSame([R::FOUND, [$first->id]], [$this->resolve('GARCIA Alexandre')[0], $this->resolve('GARCIA Alexandre')[2]]);
        $this->assertSame([$second->id], $this->resolve('GARCIA Alexandre (Michel)')[2]);
    }

    public function test_initials_matching_several_authors_make_a_new_one(): void
    {
        $this->author('Martin', 'Louis', 'MARTIN Louis');
        $this->author('Martin', 'Lucie', 'MARTIN Lucie');

        $this->assertSame([R::CREATE, 'MARTIN L.', [], 'prénom en initiales, 2 fiches possibles'], $this->resolve('MARTIN L.'));
    }

    public function test_spellings_of_a_new_name_are_grouped_under_the_most_frequent(): void
    {
        foreach (['PUGI Jean-Pierre', 'PUGI Jean-Pierre', 'PUGI Jean-pierre'] as $label) {
            Title::create(['name' => 'Texte', 'type' => 'novel', 'variant_type' => 'premier', 'translators' => $label,
                'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu']);
        }

        $create = array_values(TranslatorLinker::plan()['create']);

        $this->assertCount(1, $create);
        $this->assertSame(['PUGI Jean-Pierre', 3], [$create[0]['nom_bdfi'], $create[0]['titles']]);
    }
}
