<?php

namespace App\Filament\App\Widgets;

use App\Services\ReportService;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/** "Este mes Puntual te ayudó a recuperar X citas (≈ $Y)". */
class RecoveredAppointments extends Widget
{
    protected string $view = 'filament.app.widgets.recovered-appointments';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->managesAllAppointments() ?? false;
    }

    protected function getViewData(): array
    {
        $report = ReportService::for(Filament::getTenant());

        return ['recovered' => $report->recovered(), 'summary' => $report->monthSummary()];
    }
}
