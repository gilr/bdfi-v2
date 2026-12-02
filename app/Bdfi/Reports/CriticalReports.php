<?php

namespace App\Bdfi\Reports;

use Illuminate\Support\Facades\Cache;

/**
 * Rapports d'erreurs critiques dont le nombre de cas s'affiche en tête de la page d'accueil de l'administration.
 * Pour en ajouter un : une ligne dans counters() (libellé, fonction de comptage, lien vers le rapport).
 * Les nombres sont mis en cache quelques minutes (comptages parfois coûteux) : la correction d'un cas
 * peut donc mettre un peu de temps à se voir.
 */
final class CriticalReports
{
    private const CACHE_KEY = 'admin-critical-reports';
    private const CACHE_SECONDS = 120;

    /** @return array<int, array{label: string, count: int, url: string}> */
    public static function counters(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => [
            ['label' => 'Ouvrages sans contenu', 'count' => PublicationsWithoutContent::count(), 'url' => '/admin/rapports/publications-sans-contenu'],
            ['label' => 'Erreurs sur variantes', 'count' => VariantErrors::count(), 'url' => '/admin/rapports/erreurs-variantes'],
            ['label' => 'Dates auteurs erronées', 'count' => AuthorDateErrors::count(), 'url' => '/admin/rapports/dates-bizarres'],
            ['label' => 'Textes : fr avant original', 'count' => TitleDateErrors::count(), 'url' => '/admin/rapports/textes-dates'],
            ['label' => 'Ouvrages avant leurs textes', 'count' => PublicationTextDateErrors::count(), 'url' => '/admin/rapports/publications-dates-textes'],
            ['label' => 'Type ouvrage / contenu', 'count' => PublicationContentTypeErrors::count(), 'url' => '/admin/rapports/publications-types-contenus'],
        ]);
    }

    /** Oublie les nombres en cache (après une correction, ou dans les tests) */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
