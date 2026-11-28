<?php

namespace App\Livewire;

use App\Enums\PublicationStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

/**
 * Évolution annuelle des publications parues : inédits ou rééditions.
 * Le texte principal (première entrée du sommaire) décide : inédit si sa première parution
 * française (copyright_fr) a lieu la même année que la publication, réédition si elle est antérieure.
 * Les retirages (table reprints), trop peu saisis, ne sont pas comptés.
 */
class PublicationsByNoveltyChart extends ChartWidget
{
    protected static ?string $heading = 'Évolution des publications : inédits et rééditions';

    public function getDescription(): ?string
    {
        return "Nombre annuel de publications parues, selon que leur texte principal paraît pour la première fois en français (inédit) ou a déjà été publié auparavant (réédition). Retirages non comptés.";
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        // Première entrée du sommaire de chaque publication
        $mainEntry = DB::table('table_of_content')
            ->whereNull('deleted_at')
            ->groupBy('publication_id')
            ->selectRaw('publication_id, MIN(id) as id');

        $perPublication = DB::table('publications as p')
            ->joinSub($mainEntry, 'm', 'm.publication_id', '=', 'p.id')
            ->join('table_of_content as tc', 'tc.id', '=', 'm.id')
            ->join('titles as t', 't.id', '=', 'tc.title_id')
            ->whereNull('p.deleted_at')
            ->where('p.status', PublicationStatus::PUBLIE->value)
            ->whereRaw("SUBSTRING(p.approximate_parution, 1, 4) REGEXP '^[0-9]{4}$'")
            ->whereRaw("SUBSTRING(t.copyright_fr, 1, 4) REGEXP '^[0-9]{4}$'")
            ->selectRaw("SUBSTRING(p.approximate_parution, 1, 4) as year,
                CASE WHEN SUBSTRING(t.copyright_fr, 1, 4) < SUBSTRING(p.approximate_parution, 1, 4) THEN 'reedition' ELSE 'inedit' END as kind");

        $data = DB::query()->fromSub($perPublication, 's')
            ->groupBy('year', 'kind')
            ->orderBy('year')
            ->selectRaw('year, kind, COUNT(*) as count')
            ->get();

        $years = $data->pluck('year')->unique()->sort()->values()->all();
        $series = [
            'inedit' => ['label' => 'Inédits', 'color' => '#e377c2'],
            'reedition' => ['label' => 'Rééditions', 'color' => '#1f77b4'],
        ];

        $counts = array_fill_keys(array_keys($series), array_fill(0, count($years), 0));
        foreach ($data as $item) {
            $counts[$item->kind][array_search($item->year, $years)] = (int) $item->count;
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
