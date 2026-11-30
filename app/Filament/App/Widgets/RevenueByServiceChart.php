<?php

namespace App\Filament\App\Widgets;

use App\Services\ReportService;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class RevenueByServiceChart extends ChartWidget
{
    protected ?string $heading = 'Ingresos estimados por servicio';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected ?string $maxHeight = '280px';

    public ?string $filter = 'service';

    public static function canView(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    protected function getFilters(): ?array
    {
        return ['service' => 'Por servicio', 'staff' => 'Por profesional'];
    }

    public function getHeading(): string
    {
        return $this->filter === 'staff' ? 'Ingresos estimados por profesional' : 'Ingresos estimados por servicio';
    }

    protected function getData(): array
    {
        $rows = ReportService::for(Filament::getTenant())->revenueBy($this->filter ?? 'service');

        return [
            'datasets' => [[
                'label' => 'USD',
                'data' => $rows->pluck('total')->all(),
                'backgroundColor' => '#2563eb',
                'borderRadius' => 6,
            ]],
            'labels' => $rows->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['ticks' => ['precision' => 0]]]];
    }
}
