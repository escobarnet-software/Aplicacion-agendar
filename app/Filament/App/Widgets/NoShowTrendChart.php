<?php

namespace App\Filament\App\Widgets;

use App\Services\ReportService;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class NoShowTrendChart extends ChartWidget
{
    protected ?string $heading = 'Inasistencia por mes';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return auth()->user()?->managesAllAppointments() ?? false;
    }

    protected function getData(): array
    {
        $trend = ReportService::for(Filament::getTenant())->noShowTrend();

        return [
            'datasets' => [[
                'label' => '% de inasistencia',
                'data' => array_map(fn ($r) => $r === null ? null : round($r * 100, 1), array_values($trend)),
                'borderColor' => '#dc2626',
                'backgroundColor' => 'rgba(220,38,38,.08)',
                'fill' => true,
                'tension' => 0.3,
                'spanGaps' => true,
            ]],
            'labels' => array_keys($trend),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['callback' => null]]]];
    }
}
