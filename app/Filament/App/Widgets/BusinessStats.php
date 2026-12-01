<?php

namespace App\Filament\App\Widgets;

use App\Services\ReportService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->managesAllAppointments() ?? false;
    }

    protected function getStats(): array
    {
        $report = ReportService::for(Filament::getTenant());
        $s = $report->monthSummary();
        $with = $report->noShowRate(true);
        $without = $report->noShowRate(false);
        $pct = fn (?float $r) => $r === null ? '—' : number_format($r * 100, 1).' %';

        return [
            Stat::make('Citas este mes', number_format($s['total']))
                ->description($s['confirmed_by_whatsapp'].' dijeron «Sí asistiré» por WhatsApp')
                ->icon('heroicon-o-calendar-days'),
            Stat::make('Inasistencia este mes', $pct($s['no_show_rate']))
                ->description($s['no_shows'].' de '.$s['finished'].' citas ya atendidas')
                ->icon('heroicon-o-user-minus')
                ->color($s['no_show_rate'] !== null && $s['no_show_rate'] > 0.1 ? 'danger' : 'success'),
            Stat::make('Inasistencia con recordatorio', $pct($with['rate']))
                ->description('Sin recordatorio: '.$pct($without['rate']).' · últimos 6 meses')
                ->icon('heroicon-o-chat-bubble-left-right'),
            Stat::make('Ingresos estimados del mes', '$'.number_format($s['revenue'], 2))
                ->description('Citas atendidas y agendadas')
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
