<?php

namespace App\Bdfi\Reports;

use App\Enums\PublicationContent;
use App\Enums\TitleType;
use Illuminate\Support\Facades\DB;

/**
 * Cohérence entre le type d'une publication et les textes de niveau 0 de son sommaire, à deux niveaux de gravité :
 *
 *  - ERREURS (critiques, comptées sur l'accueil de l'administration) :
 *      · un omnibus ou un périodique n'a pas exactement un texte au niveau 0 (le conteneur) ;
 *      · aucun texte de niveau 0 n'est d'un type admis pour la publication (PublicationContent::mainContentTypes) :
 *        par exemple un "recueil" dont le seul texte de niveau 0 est un roman, ou un sommaire sans niveau 0.
 *  - À EXAMINER (non comptés) : pour les types qui admettent des paratextes au niveau 0 (roman, fiction courte,
 *    non-fiction, compilation : PublicationContent::allowsLevelZeroSiblings), un texte de niveau 0 qui n'est ni
 *    le contenu principal ni d'un type de paratexte connu (PublicationContent::paratextTypes), par exemple une
 *    nouvelle supplémentaire dans un roman : œuvre mal classée, ou nouveau type de paratexte à reconnaître.
 *
 * Les publications sans aucune ligne de sommaire relèvent d'un autre rapport ; les ouvrages "jamais parus" sont ignorés.
 * Le titre du contenu principal n'est pas comparé à celui de la publication (il y a des exceptions légitimes).
 */
final class PublicationContentTypeErrors
{
    /**
     * @return array{errors: array<int, object>, review: array<int, object>}
     *         publications (publication_id, publication, publisher, pub_date, type, status) avec ->problems[] et
     *         ->level0 (textes de niveau 0 : title_id, title, type, order), triées par date de publication puis titre
     */
    public static function detect(): array
    {
        $level0 = DB::table('table_of_content as toc')
            ->join('publications as p', 'p.id', '=', 'toc.publication_id')
            ->join('titles as t', 't.id', '=', 'toc.title_id')
            ->leftJoin('publishers as pu', 'pu.id', '=', 'p.publisher_id')
            ->whereNull('toc.deleted_at')->whereNull('p.deleted_at')->whereNull('t.deleted_at')
            ->where('p.status', '<>', 'abandon')
            ->where('toc.level', 0)
            ->select('p.id as publication_id', 'p.name as publication', 'pu.name as publisher', 'p.approximate_parution as pub_date',
                'p.type as pub_type', 'p.status', 't.id as title_id', 't.name as title', 't.type as title_type', 'toc.order')
            ->orderBy('toc.order')->orderBy('toc.id')
            ->get()
            ->groupBy('publication_id');

        // Publications dont le sommaire n'a aucun texte au niveau 0 (mais au moins un texte)
        $noLevel0 = DB::table('publications as p')
            ->leftJoin('publishers as pu', 'pu.id', '=', 'p.publisher_id')
            ->whereNull('p.deleted_at')->where('p.status', '<>', 'abandon')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('table_of_content as a')
                ->whereColumn('a.publication_id', 'p.id')->whereNull('a.deleted_at'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('table_of_content as b')
                ->whereColumn('b.publication_id', 'p.id')->whereNull('b.deleted_at')->where('b.level', 0))
            ->select('p.id as publication_id', 'p.name as publication', 'pu.name as publisher', 'p.approximate_parution as pub_date',
                'p.type as pub_type', 'p.status')
            ->get();

        $errors = [];
        $review = [];

        foreach ($noLevel0 as $p) {
            $p->level0 = [];
            $p->problems = ['Aucun texte au niveau 0 : le contenu principal est attendu à la racine du sommaire'];
            $errors[] = $p;
        }

        foreach ($level0 as $rows) {
            $p = clone $rows->first();
            $type = PublicationContent::tryFrom((string) $p->pub_type);
            if (!$type) {
                continue;
            }
            $p->level0 = $rows->map(fn ($r) => (object) ['title_id' => $r->title_id, 'title' => $r->title,
                'type' => $r->title_type, 'order' => $r->order])->all();
            $admitted = array_map(fn ($t) => $t->value, $type->mainContentTypes());
            $label = fn (array $values) => implode(', ', array_map(fn ($v) => TitleType::tryFrom($v)?->getLabel() ?? $v, $values));
            $p->problems = [];

            if (!$type->allowsLevelZeroSiblings()) {
                // Omnibus, périodique : un seul texte au niveau 0, le conteneur, d'un type admis
                if (count($rows) !== 1) {
                    $p->problems[] = count($rows) . ' textes au niveau 0 (un seul attendu : le conteneur ; les autres sont dessous)';
                }
                if (!in_array($rows->first()->title_type, $admitted, true)) {
                    $p->problems[] = 'Type du texte de niveau 0 (' . (TitleType::tryFrom($rows->first()->title_type)?->getLabel() ?? $rows->first()->title_type)
                        . ') incompatible avec ' . $type->getLabel() . ' (types admis : ' . $label($admitted) . ')';
                }
                if ($p->problems) {
                    $errors[] = $p;
                }

                continue;
            }

            // Autres types : un texte de niveau 0 d'un type admis, plus éventuellement des paratextes
            $main = $rows->first(fn ($r) => in_array($r->title_type, $admitted, true));
            if (!$main) {
                $p->problems[] = 'Aucun texte de niveau 0 d\'un type compatible avec ' . $type->getLabel() . ' (types admis : ' . $label($admitted) . ')';
                $errors[] = $p;

                continue;
            }

            $paratexts = array_map(fn ($t) => $t->value, PublicationContent::paratextTypes());
            foreach ($rows as $r) {
                if ($r->title_id !== $main->title_id && !in_array($r->title_type, $paratexts, true)) {
                    $p->problems[] = 'Texte de niveau 0 qui n\'est ni le contenu principal ni un paratexte : « ' . $r->title . ' » ('
                        . (TitleType::tryFrom($r->title_type)?->getLabel() ?? $r->title_type) . ')';
                }
            }
            if ($p->problems) {
                $review[] = $p;
            }
        }

        $sort = fn ($a, $b) => [$a->pub_date, $a->publication] <=> [$b->pub_date, $b->publication];
        usort($errors, $sort);
        usort($review, $sort);

        return ['errors' => $errors, 'review' => $review];
    }

    /** Nombre d'erreurs critiques (les cas "à examiner" ne sont pas comptés) */
    public static function count(): int
    {
        return count(self::detect()['errors']);
    }
}
