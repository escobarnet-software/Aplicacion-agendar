<?php

namespace App\Support\Excel;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reporte de Excel con estilo: encabezado con el negocio, tabla con filtros,
 * filas alternadas, formatos de moneda y fecha, totales, una hoja "General"
 * y (opcional) una hoja por mes.
 *
 * Tipos de columna: text, money, int, date, datetime, time, percent.
 */
class ExcelReport
{
    public const MONTHS = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    protected const BLUE = '1D4ED8';

    protected const INK = '0B0C0E';

    protected array $columns = [];

    protected Collection $rows;

    protected ?string $monthKey = null;

    protected array $extraSheets = [];

    protected ?string $subtitle = null;

    public function __construct(protected string $title, protected string $businessName, protected string $timezone = 'America/El_Salvador')
    {
        $this->rows = collect();
    }

    public static function make(string $title, string $businessName, string $timezone = 'America/El_Salvador'): static
    {
        return new static($title, $businessName, $timezone);
    }

    /** @param  array<string, array{0: string, 1?: string, 2?: int}>  $columns  key => [encabezado, tipo, ancho] */
    public function columns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    public function rows(iterable $rows): static
    {
        $this->rows = collect($rows);

        return $this;
    }

    public function subtitle(?string $subtitle): static
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    /** Agrega una hoja por mes según la fecha de esta columna. */
    public function sheetPerMonth(string $dateKey): static
    {
        $this->monthKey = $dateKey;

        return $this;
    }

    /**
     * Hoja adicional (por ejemplo, un resumen).
     *
     * @param  array<string, array>  $columns
     */
    public function addSheet(string $name, array $columns, iterable $rows): static
    {
        $this->extraSheets[] = [$name, $columns, collect($rows)];

        return $this;
    }

    public function build(): Spreadsheet
    {
        $book = new Spreadsheet;
        $book->getProperties()->setCreator(config('saas.name'))->setTitle($this->title)->setCompany(config('saas.company'));
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $this->fillSheet($book->getActiveSheet(), 'General', $this->columns, $this->rows, $this->subtitle);

        foreach ($this->extraSheets as [$name, $columns, $rows]) {
            $this->fillSheet($book->createSheet(), $name, $columns, $rows, null);
        }

        if ($this->monthKey) {
            $groups = $this->rows
                ->filter(fn ($r) => $r[$this->monthKey] instanceof CarbonInterface)
                ->sortBy(fn ($r) => $r[$this->monthKey]->getTimestamp())
                ->groupBy(fn ($r) => $r[$this->monthKey]->copy()->setTimezone($this->timezone)->format('Y-m'));

            foreach ($groups as $ym => $rows) {
                [$y, $m] = explode('-', $ym);
                $label = self::MONTHS[(int) $m].' '.$y;
                $this->fillSheet($book->createSheet(), $label, $this->columns, $rows, $label);
            }
        }

        $book->setActiveSheetIndex(0);

        return $book;
    }

    public function download(string $filename): StreamedResponse
    {
        $book = $this->build();

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function save(string $path): void
    {
        (new Xlsx($this->build()))->save($path);
    }

    protected function fillSheet(Worksheet $sheet, string $name, array $columns, Collection $rows, ?string $subtitle): void
    {
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $name), 0, 31));
        $sheet->setShowGridlines(false);
        $count = count($columns);
        $last = Coordinate::stringFromColumnIndex(max($count, 1));

        // Encabezado del reporte
        $sheet->setCellValue('A1', $this->businessName);
        $sheet->setCellValue('A2', $this->title.($subtitle ? ' · '.$subtitle : ''));
        $sheet->setCellValue('A3', 'Generado el '.now($this->timezone)->format('d/m/Y g:i A').' · '.config('saas.name'));
        $sheet->mergeCells("A1:{$last}1");
        $sheet->mergeCells("A2:{$last}2");
        $sheet->mergeCells("A3:{$last}3");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::INK);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB(self::BLUE);
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setRGB('64748B');
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Encabezados de columna
        $headerRow = 5;
        $i = 1;
        foreach ($columns as $col) {
            $cell = Coordinate::stringFromColumnIndex($i).$headerRow;
            $sheet->setCellValue($cell, $col[0]);
            $sheet->getColumnDimensionByColumn($i)->setWidth($col[2] ?? $this->defaultWidth($col[1] ?? 'text'));
            $i++;
        }

        $headerRange = "A{$headerRow}:{$last}{$headerRow}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        // Datos
        $r = $headerRow + 1;
        foreach ($rows as $row) {
            $c = 1;
            foreach ($columns as $key => $col) {
                $this->writeCell($sheet, $c, $r, $row[$key] ?? null, $col[1] ?? 'text');
                $c++;
            }
            if (($r - $headerRow) % 2 === 0) {
                $sheet->getStyle("A{$r}:{$last}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            }
            $r++;
        }

        $lastData = $r - 1;

        if ($rows->isEmpty()) {
            $sheet->setCellValue("A{$r}", 'Sin registros en este período.');
            $sheet->mergeCells("A{$r}:{$last}{$r}");
            $sheet->getStyle("A{$r}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        } else {
            $sheet->setAutoFilter("A{$headerRow}:{$last}{$lastData}");
            $sheet->getStyle("A{$headerRow}:{$last}{$lastData}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
            $sheet->getStyle("A{$headerRow}:{$last}{$lastData}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('E2E8F0');

            // Totales
            $total = $lastData + 1;
            $sheet->setCellValue("A{$total}", 'Total: '.$rows->count().' '.($rows->count() === 1 ? 'registro' : 'registros'));
            $c = 1;
            foreach ($columns as $col) {
                if (in_array($col[1] ?? 'text', ['money', 'int'], true) && $c > 1) {
                    $letter = Coordinate::stringFromColumnIndex($c);
                    $sheet->setCellValue("{$letter}{$total}", "=SUBTOTAL(9,{$letter}".($headerRow + 1).":{$letter}{$lastData})");
                    $sheet->getStyle("{$letter}{$total}")->getNumberFormat()->setFormatCode(($col[1] ?? '') === 'money' ? '"$"#,##0.00' : '#,##0');
                }
                $c++;
            }
            $sheet->getStyle("A{$total}:{$last}{$total}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::BLUE]]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
            ]);
        }

        $sheet->freezePane('A'.($headerRow + 1));
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
    }

    protected function writeCell(Worksheet $sheet, int $col, int $row, mixed $value, string $type): void
    {
        $coord = Coordinate::stringFromColumnIndex($col).$row;

        if ($value === null || $value === '') {
            return;
        }

        switch ($type) {
            case 'money':
                $sheet->setCellValue($coord, (float) $value);
                $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                break;
            case 'int':
                $sheet->setCellValue($coord, (int) $value);
                $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0');
                break;
            case 'percent':
                $sheet->setCellValue($coord, (float) $value);
                $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('0.0%');
                break;
            case 'date':
            case 'datetime':
            case 'time':
                $local = $value instanceof CarbonInterface ? $value->copy()->setTimezone($this->timezone) : Carbon::parse($value, $this->timezone);
                $sheet->setCellValue($coord, ExcelDate::PHPToExcel(new \DateTime($local->format('Y-m-d H:i:s'))));
                $sheet->getStyle($coord)->getNumberFormat()->setFormatCode(match ($type) {
                    'date' => 'dd/mm/yyyy',
                    'time' => 'h:mm AM/PM',
                    default => 'dd/mm/yyyy h:mm AM/PM',
                });
                break;
            default:
                $sheet->setCellValueExplicit($coord, (string) $value, DataType::TYPE_STRING);
        }
    }

    protected function defaultWidth(string $type): int
    {
        return match ($type) {
            'money', 'int', 'percent', 'time' => 12,
            'date' => 13,
            'datetime' => 20,
            default => 24,
        };
    }
}
