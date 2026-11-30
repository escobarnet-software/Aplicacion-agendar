<?php

namespace App\Filament\App\Widgets;

use App\Exports\BusinessExports;
use App\Services\AuditLogger;
use App\Services\DemandReport;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Illuminate\Support\Str;

/** Demanda en Inicio: días y horas más pedidos, mapa de calor y reporte personalizado. */
class DemandOverview extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions, InteractsWithSchemas;

    protected string $view = 'filament.app.widgets.demand-overview';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public int $days = 90;

    public static function canView(): bool
    {
        return auth()->user()?->managesAllAppointments() ?? false;
    }

    protected function getViewData(): array
    {
        $business = Filament::getTenant();
        $report = DemandReport::for($business, CarbonImmutable::now($business->timezone)->subDays($this->days - 1));

        return [
            'summary' => $report->summary(),
            'byDay' => $report->byWeekday(),
            'heat' => $report->heatmap(),
            'top' => $report->topSearchedDates(5),
        ];
    }

    public function customReportAction(): Action
    {
        return Action::make('customReport')
            ->label('Reporte personalizado')
            ->icon(Heroicon::OutlinedDocumentChartBar)
            ->modalHeading('Reporte personalizado en Excel')
            ->modalDescription('Citas del rango (general, resumen y una hoja por mes) más las secciones que elija.')
            ->modalSubmitActionLabel('Descargar Excel')
            ->fillForm(fn () => [
                'from' => now(Filament::getTenant()->timezone)->startOfMonth()->toDateString(),
                'to' => now(Filament::getTenant()->timezone)->toDateString(),
                'sections' => ['clientes', 'demanda'],
            ])
            ->schema([
                Grid::make(2)->schema([
                    DatePicker::make('from')->label('Desde')->required()->native(false)->displayFormat('d/m/Y'),
                    DatePicker::make('to')->label('Hasta')->required()->native(false)->displayFormat('d/m/Y')->afterOrEqual('from'),
                ]),
                CheckboxList::make('sections')->label('Incluir además')->options([
                    'clientes' => 'Clientes nuevos del período',
                    'demanda' => 'Demanda: días, horas, mapa de calor y días más buscados',
                ]),
            ])
            ->action(function (array $data) {
                $business = Filament::getTenant();
                app(AuditLogger::class)->log('exportar.reporte_personalizado', null, $data, $business);

                return BusinessExports::for($business)
                    ->custom($data['from'], $data['to'], $data['sections'] ?? [])
                    ->download(Str::slug($business->name).'-reporte-'.$data['from'].'-a-'.$data['to'].'.xlsx');
            });
    }
}
