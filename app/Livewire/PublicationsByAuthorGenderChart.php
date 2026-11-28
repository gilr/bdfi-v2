<?php

namespace App\Livewire;

use App\Enums\PublicationStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

/**
 * Évolution annuelle des publications parues, réparties selon le genre des auteurs.
 * Une publication n'est comptée que si tous ses auteurs (rôle 'author', hors anthologistes)
 * sont du même genre connu : les cas mixtes ou avec un genre inconnu sont écartés.
 */
class PublicationsByAuthorGenderChart extends ChartWidget
{
    protected static ?string $heading = 'Évolution des publications avec répartition auteur / autrice';

    public function getDescription(): ?string
    {
        return "Nombre annuel de publications parues, selon que leurs auteurs sont des hommes ou des femmes. Ouvrages co-écrits par des auteurs de genres différents, ou de genre inconnu, non comptés.";
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        // Une ligne par publication : année + genre commun de ses auteurs ('X' si mixte ou inconnu)
        $perPublication = DB::table('publications as p')
            ->join('author_publication as ap', function ($join) {
                $join->on('ap.publication_id', '=', 'p.id')
                    ->where('ap.role', 'author')
                    ->whereNull('ap.deleted_at');
            })
            ->join('authors as a', 'a.id', '=', 'ap.author_id')
            ->whereNull('p.deleted_at')
            ->where('p.status', PublicationStatus::PUBLIE->value)
            ->whereRaw("SUBSTRING(p.approximate_parution, 1, 4) REGEXP '^[0-9]{4}$'")
            ->groupBy('p.id', 'year')
            ->selectRaw("SUBSTRING(p.approximate_parution, 1, 4) as year,
                CASE WHEN MIN(a.gender) = MAX(a.gender) AND MIN(a.gender) IN ('H', 'F') THEN MIN(a.gender) ELSE 'X' END as gender");

        $data = DB::query()->fromSub($perPublication, 's')
            ->whereIn('gender', ['H', 'F'])
            ->groupBy('year', 'gender')
            ->orderBy('year')
            ->selectRaw('year, gender, COUNT(*) as count')
            ->get();

        $years = $data->pluck('year')->unique()->sort()->values()->all();
        $series = [
            'H' => ['label' => 'Auteurs', 'color' => '#9467bd'],
            'F' => ['label' => 'Autrices', 'color' => '#2ca02c'],
        ];

        $counts = array_fill_keys(array_keys($series), array_fill(0, count($years), 0));
        foreach ($data as $item) {
            $counts[$item->gender][array_search($item->year, $years)] = (int) $item->count;
        }

        // Une courbe pour le total, puis une par catégorie
        $total = array_map(fn (...$values) => array_sum($values), ...array_values($counts));
        $lines = array_merge(
            [['label' => 'Total', 'data' => $total, 'color' => '#555555']],
            array_map(fn ($key, $serie) => $serie + ['data' => $counts[$key]], array_keys($series), $series)
        );

        $datasets = [];
        foreach ($lines as $line) {
            $datasets[] = [
                'label' => $line['label'],
                'data' => $line['data'],
                'borderColor' => $line['color'],
                'backgroundColor' => $line['color'],
                'fill' => false,
                'tension' => 0,
                'pointRadius' => 2,
            ];
        }

        return [
            'labels' => $years,
            'datasets' => $datasets,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['position' => 'top'],
            ],
            'scales' => [
                'y' => ['beginAtZero' => true],
            ],
        ];
    }
}
