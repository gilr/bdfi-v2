<?php

namespace App\Bdfi\Reports;

use Illuminate\Support\Facades\DB;

/**
 * Dates de naissance et de décès d'auteurs potentiellement erronées (les "circa" ont leur propre rapport) :
 *  - format invalide (ne respectant pas AAAA-MM-JJ ou AAAA-circa, par exemple après une modification
 *    directe en base), mois inexistant, jour sans mois, ou jour inexistant pour le mois (31 juin, 29 février...)
 *  - date de naissance ou de décès postérieure à aujourd'hui
 *  - naissance postérieure au décès
 *  - durée de vie anormale (moins de LIFESPAN_MIN ans ou plus de LIFESPAN_MAX ans)
 * Utilisé par le rapport /admin/rapports/dates-bizarres et par le compteur d'erreurs critiques.
 */
final class AuthorDateErrors
{
    /** Durées de vie (en années) en dehors desquelles une fiche est signalée (max constaté fin 2026 : 105 ans, min : 24 ans) */
    public const LIFESPAN_MIN = 18;
    public const LIFESPAN_MAX = 110;

    private const MONTHS = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /**
     * Auteurs (non supprimés) dont une date pose problème, triés par nom puis prénom ;
     * chacun porte la liste de ses problèmes dans ->problems.
     */
    public static function list(): array
    {
        $today = ['y' => (int) date('Y'), 'm' => (int) date('m'), 'd' => (int) date('d')];

        $candidates = DB::table('authors')
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNotNull('birth_date')->orWhereNotNull('date_death'))
            ->select('id', 'nom_bdfi', 'name', 'first_name', 'birth_date', 'date_death', 'slug')
            ->orderBy('name')->orderBy('first_name')
            ->get();

        $authors = [];
        foreach ($candidates as $author) {
            $problems = self::problems($author->birth_date, $author->date_death, $today);
            if ($problems) {
                $author->problems = $problems;
                $authors[] = $author;
            }
        }
        return $authors;
    }

    public static function count(): int
    {
        return count(self::list());
    }

    /** Problèmes détectés sur un couple de dates (naissance, décès) */
    private static function problems(?string $birthDate, ?string $deathDate, array $today): array
    {
        $birth = self::parse($birthDate);
        $death = self::parse($deathDate);
        $problems = [];

        if (is_string($birth)) {
            $problems[] = 'Date de naissance : ' . $birth;
        }
        if (is_string($death)) {
            $problems[] = 'Date de décès : ' . $death;
        }
        if (is_array($birth) && self::compare($birth, $today) > 0) {
            $problems[] = 'Naissance dans le futur';
        }
        if (is_array($death) && self::compare($death, $today) > 0) {
            $problems[] = 'Décès dans le futur';
        }
        if (is_array($birth) && is_array($death)) {
            if (self::compare($birth, $death) > 0) {
                $problems[] = 'Naissance postérieure au décès';
            }
            else {
                $age = $death['y'] - $birth['y'];
                if ($age > self::LIFESPAN_MAX) {
                    $problems[] = "Durée de vie de $age ans (plus de " . self::LIFESPAN_MAX . ' ans)';
                }
                elseif ($age < self::LIFESPAN_MIN) {
                    $problems[] = "Durée de vie de $age ans (moins de " . self::LIFESPAN_MIN . ' ans)';
                }
            }
        }
        return $problems;
    }

    /**
     * Découpe une date au format BDFI (AAAA-MM-JJ, avec 0000 / 00 pour les parties inconnues, ou AAAA-circa ;
     * l'année peut être négative : -0120-00-00, -800-circa).
     * Retourne null si la date est absente ou entièrement inconnue, un message (chaîne) si elle est invalide,
     * sinon ['y' => année, 'm' => mois (0 si inconnu), 'd' => jour (0 si inconnu)].
     */
    public static function parse(?string $date): array|string|null
    {
        if ($date === null || $date === '') {
            return null;
        }
        // Année : 4 caractères comme à la saisie Filament (1983, 0315, -800), ou -0120 (rappel du rapport)
        // Toute autre forme (modification directe en base...) est signalée comme format invalide.
        if (preg_match('/^([012]\d{3}|-\d{3,4})-circa$/', $date, $m)) {
            return ((int) $m[1] === 0) ? null : ['y' => (int) $m[1], 'm' => 0, 'd' => 0];
        }
        if (!preg_match('/^([012]\d{3}|-\d{3,4})-(\d{2})-(\d{2})$/', $date, $m)) {
            return 'format invalide (attendu : AAAA-MM-JJ ou AAAA-circa)';
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($mo > 12) {
            return "mois inexistant ($mo)";
        }
        if ($mo === 0 && $d !== 0) {
            return 'jour indiqué sans mois';
        }
        // Nombre de jours du mois, 29 février compris selon l'année (années négatives : traitées comme bissextiles)
        if ($mo !== 0 && $d !== 0 && !checkdate($mo, $d, $y > 0 ? $y : 2000)) {
            $max = (int) (new \DateTime(sprintf('%04d-%02d-01', $y > 0 ? $y : 2000, $mo)))->format('t');
            $month = self::MONTHS[$mo];
            return "le $d $month" . ($y > 0 ? " $y" : '') . " n'existe pas ($month : $max jours"
                . (($mo === 2 && $d === 29) ? ', année non bissextile' : '') . ')';
        }
        return ($y === 0) ? null : ['y' => $y, 'm' => $mo, 'd' => $d];
    }

    /**
     * Compare deux dates découpées, en ne tenant compte que des parties connues des deux côtés.
     * Retourne -1, 0 ou 1 (0 si l'ordre ne peut pas être établi : même année et mois ou jour inconnu).
     */
    private static function compare(array $a, array $b): int
    {
        foreach (['y', 'm', 'd'] as $part) {
            if ($part !== 'y' && ($a[$part] === 0 || $b[$part] === 0)) {
                return 0;
            }
            if ($a[$part] !== $b[$part]) {
                return $a[$part] <=> $b[$part];
            }
        }
        return 0;
    }
}
