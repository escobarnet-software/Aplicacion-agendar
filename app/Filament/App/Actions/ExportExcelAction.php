<?php

namespace App\Filament\App\Actions;

use App\Exports\BusinessExports;
use App\Models\Staff;
use App\Services\AuditLogger;
use App\Support\Excel\ExcelReport;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Botón «Exportar a Excel» con rango de fechas opcional. */
class ExportExcelAction
{
    /**
     * @param  Closure(BusinessExports, array): ExcelReport  $build
     */
    public static function make(string $name, string $fileLabel, Closure $build, bool $withDates = true, bool $withStaff = false): Action
    {
        return Action::make($name)
            ->label('Exportar a Excel')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->modalHeading('Exportar a Excel')
            ->modalDescription('El archivo trae una hoja general y una hoja por mes, con totales y filtros.')
            ->modalSubmitActionLabel('Descargar Excel')
            ->schema(array_filter([
                $withDates ? Grid::make(2)->schema([
                    DatePicker::make('from')->label('Desde (opcional)')->native(false)->displayFormat('d/m/Y'),
                    DatePicker::make('to')->label('Hasta (opcional)')->native(false)->displayFormat('d/m/Y')->afterOrEqual('from'),
                ]) : null,
                $withStaff && ! auth()->user()?->isProfessional() ? Select::make('staff_id')->label('Profesional')->placeholder('Todos')
                    ->options(fn () => Staff::orderBy('sort_order')->pluck('name', 'id'))->native(false) : null,
            ]))
            ->action(function (array $data) use ($build, $fileLabel) {
                $business = Filament::getTenant();

                if (auth()->user()->isProfessional()) {
                    $data['staff_id'] = auth()->user()->staffProfile?->id ?? -1;
                }

                $report = $build(BusinessExports::for($business), $data);

                app(AuditLogger::class)->log('exportar.excel', null, ['reporte' => $fileLabel] + array_filter($data), $business);

                return $report->download(Str::slug($business->name).'-'.Str::slug($fileLabel).'-'.now($business->timezone)->format('Y-m-d').'.xlsx');
            });
    }
}
