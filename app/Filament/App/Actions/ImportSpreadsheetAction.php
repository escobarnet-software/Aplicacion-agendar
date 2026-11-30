<?php

namespace App\Filament\App\Actions;

use App\Imports\BusinessImporter;
use App\Services\AuditLogger;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Importar desde CSV o Excel, con plantilla descargable. */
class ImportSpreadsheetAction
{
    protected const LABELS = ['customers' => 'clientes', 'appointments' => 'citas', 'staff' => 'profesionales'];

    public static function make(string $type): ActionGroup
    {
        $label = self::LABELS[$type];

        return ActionGroup::make([
            Action::make('import_'.$type)
                ->label('Importar '.$label.' (CSV o Excel)')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Importar '.$label)
                ->modalDescription('Suba un archivo .xlsx, .xls, .ods o .csv. La primera fila debe tener los encabezados; descargue la plantilla si tiene dudas. Máximo '.number_format(BusinessImporter::MAX_ROWS).' filas.')
                ->modalSubmitActionLabel('Importar')
                ->schema([
                    FileUpload::make('file')
                        ->label('Archivo')
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes([
                            'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.oasis.opendocument.spreadsheet',
                        ])
                        ->maxSize(10240)
                        ->required(),
                ])
                ->action(function (array $data) use ($type, $label) {
                    $business = Filament::getTenant();
                    $path = Storage::disk('local')->path($data['file']);
                    $importer = new BusinessImporter($business);

                    try {
                        $rows = $importer->read($path);
                    } catch (\Throwable) {
                        Notification::make()->danger()->title('No pudimos leer el archivo')->body('Revise que sea un Excel o CSV válido.')->send();

                        return;
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }

                    match ($type) {
                        'customers' => $importer->customers($rows),
                        'appointments' => $importer->appointments($rows),
                        'staff' => $importer->staff($rows),
                    };

                    app(AuditLogger::class)->log('importar.'.$type, null, ['nuevos' => $importer->created, 'actualizados' => $importer->updated, 'errores' => count($importer->errors)], $business);

                    $body = "Nuevos: {$importer->created} · Actualizados: {$importer->updated}";
                    if ($importer->errors) {
                        $body .= ' · Con problemas: '.count($importer->errors)."\n\n".implode("\n", array_slice($importer->errors, 0, 8));
                        if (count($importer->errors) > 8) {
                            $body .= "\n…y ".(count($importer->errors) - 8).' más.';
                        }
                    }

                    Notification::make()
                        ->title('Importación de '.$label.' terminada')
                        ->body($body)
                        ->{$importer->errors ? 'warning' : 'success'}()
                        ->persistent()
                        ->send();
                }),
            Action::make('template_'.$type)
                ->label('Descargar plantilla de '.$label)
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->action(function () use ($type, $label) {
                    $book = new Spreadsheet;
                    $sheet = $book->getActiveSheet()->setTitle('Plantilla');
                    $sheet->fromArray([BusinessImporter::templateColumns($type), BusinessImporter::templateExample($type)]);
                    $last = $sheet->getHighestColumn();
                    $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                    $sheet->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1D4ED8');
                    foreach (range('A', $last) as $col) {
                        $sheet->getColumnDimension($col)->setWidth(24);
                    }

                    return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'plantilla-'.$label.'.xlsx');
                }),
        ])
            ->label('Importar')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->button()
            ->color('gray');
    }
}
