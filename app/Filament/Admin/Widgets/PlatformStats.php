<?php

namespace App\Filament\Admin\Widgets;

use App\Services\PlatformMetrics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $m = app(PlatformMetrics::class);
        $states = $m->businessesByState();
        $messages = $m->messagesThisMonth();

        return [
            Stat::make('Ingreso mensual recurrente', '$'.number_format($m->mrr(), 2))
                ->description($states['activa'] === 1 ? '1 negocio pagando' : $states['activa'].' negocios pagando')
                ->icon('heroicon-o-banknotes')->color('success'),
            Stat::make('En prueba', (string) $states['prueba'])
                ->description('Prueba gratis de '.config('saas.trial_days').' días')
                ->icon('heroicon-o-sparkles')->color('info'),
            Stat::make('Vencidos o en gracia', (string) ($states['gracia'] + $states['solo_lectura']))
                ->description($states['gracia'].' en gracia · '.$states['solo_lectura'].' en solo lectura · '.$states['suspendida'].' suspendidos')
                ->icon('heroicon-o-exclamation-triangle')->color('warning'),
            Stat::make('Mensajes de WhatsApp este mes', number_format($messages['count']))
                ->description('Costo estimado: $'.number_format($messages['cost'], 2))
                ->icon('heroicon-o-chat-bubble-left-right'),
        ];
    }
}
