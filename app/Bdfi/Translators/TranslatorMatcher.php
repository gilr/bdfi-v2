<?php

namespace App\Bdfi\Translators;

use Illuminate\Support\Facades\DB;

/**
 * Recherche d'un nom de traducteur (format « NOM Prénom ») dans la table auteurs.
 *
 * Chaque fiche est connue sous deux formes : son nom_bdfi, et « NOM Prénom » recomposé à partir de
 * name et first_name (les fiches créées en v2 n'ont pas toujours de nom_bdfi). La comparaison ignore
 * la casse et les espaces en trop ; une correspondance obtenue seulement en ignorant aussi les accents
 * est signalée « approchante », à vérifier.
 */
final class TranslatorMatcher
{
    public const EXACT = 'exact';
    public const APPROX = 'approx';
    public const AMBIGUOUS = 'ambiguous';
    public const NONE = 'none';

    /** @var array<string, int[]> clé exacte => ids des fiches */
    private array $exact = [];
    /** @var array<string, int[]> nom_bdfi exact => ids des fiches */
    private array $nomBdfi = [];
    /** @var array<string, int[]> clé sans accents => ids des fiches */
    private array $loose = [];
    /** @var array<string, int[]> « nom sans accents|initiales du prénom » => ids des fiches */
    private array $initials = [];

    public function __construct()
    {
        $authors = DB::table('authors')->whereNull('deleted_at')->get(['id', 'nom_bdfi', 'name', 'first_name']);
        foreach ($authors as $author) {
            if (filled($author->nom_bdfi)) {
                $this->add($this->nomBdfi, self::key($author->nom_bdfi), $author->id);
            }
            $forms = array_filter([
                $author->nom_bdfi,
                trim(mb_strtoupper($author->name ?? '') . ' ' . ($author->first_name ?? '')),
                trim(($author->name ?? '') . ' ' . ($author->first_name ?? '')),
            ], fn ($form) => filled($form));
            foreach ($forms as $form) {
                $this->add($this->exact, self::key($form), $author->id);
                $this->add($this->loose, self::looseKey($form), $author->id);
            }
            if (filled($author->name) && filled($author->first_name)) {
                $this->add($this->initials, self::looseKey($author->name) . '|' . self::firstNameInitials($author->first_name), $author->id);
            }
        }
    }

    /**
     * Fiches dont le nom est ce nom de famille et dont le prénom a ces initiales
     * (« DURASTANTI » + « PP » → DURASTANTI Pierre-Paul).
     *
     * @return int[]
     */
    public function findByInitials(string $surname, string $initials): array
    {
        return $this->initials[self::looseKey($surname) . '|' . mb_strtoupper($initials)] ?? [];
    }

    /** Initiales d'un prénom : première lettre de chaque partie (« Pierre-Paul » → « PP ») */
    public static function firstNameInitials(string $firstName): string
    {
        $parts = preg_split('/[\s\-]+/u', self::looseKey($firstName), -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(implode('', array_map(fn ($part) => mb_substr($part, 0, 1), $parts)));
    }

    /**
     * @return array{status: string, ids: int[]}
     *         exact / approx : une seule fiche ; ambiguous : plusieurs fiches ; none : aucune.
     */
    public function find(string $name): array
    {
        // Les libellés viennent de la v1, qui écrivait le nom_bdfi : il prime sur « NOM Prénom » recomposé
        // (« GARCIA Alexandre » et « GARCIA Alexandre (Michel) » sont deux personnes)
        $ids = $this->nomBdfi[self::key($name)] ?? [];
        if ($ids === []) {
            $ids = $this->exact[self::key($name)] ?? [];
        }
        $status = self::EXACT;
        if ($ids === []) {
            $ids = $this->loose[self::looseKey($name)] ?? [];
            $status = self::APPROX;
        }

        return match (count($ids)) {
            0 => ['status' => self::NONE, 'ids' => []],
            1 => ['status' => $status, 'ids' => $ids],
            default => ['status' => self::AMBIGUOUS, 'ids' => $ids],
        };
    }

    public static function key(string $name): string
    {
        return mb_strtolower(TranslatorLabel::clean($name));
    }

    public static function looseKey(string $name): string
    {
        // Accents retirés ; tiret = espace (« Jean-Pierre » / « Jean Pierre ») ; points et apostrophes ignorés
        $ascii = \Normalizer::normalize(self::key($name), \Normalizer::FORM_D);
        $ascii = preg_replace(['/\p{Mn}|[.\'’]/u', '/-/u'], ['', ' '], $ascii);

        return TranslatorLabel::clean($ascii);
    }

    private function add(array &$map, string $key, int $id): void
    {
        if (! in_array($id, $map[$key] ?? [], true)) {
            $map[$key][] = $id;
        }
    }
}
