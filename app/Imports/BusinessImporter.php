<?php

namespace App\Imports;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use App\Services\PlanLimitService;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Importa clientes, citas y profesionales desde CSV o Excel (.xlsx, .xls, .ods).
 * Reconoce los encabezados en español con o sin tildes.
 */
class BusinessImporter
{
    public const MAX_ROWS = 5000;

    /** Alias de encabezados → campo. */
    protected const ALIASES = [
        'name' => ['nombre', 'nombre completo', 'cliente', 'paciente', 'name'],
        'phone' => ['telefono', 'celular', 'whatsapp', 'tel', 'movil', 'phone'],
        'email' => ['correo', 'email', 'e-mail', 'correo electronico'],
        'notes' => ['notas', 'nota', 'observaciones', 'comentario', 'notes'],
        'date' => ['fecha', 'dia', 'date'],
        'time' => ['hora', 'time'],
        'service' => ['servicio', 'tratamiento', 'service'],
        'staff' => ['profesional', 'doctor', 'doctora', 'barbero', 'estilista', 'staff'],
        'status' => ['estado', 'status'],
        'price' => ['precio', 'monto', 'price'],
        'specialty' => ['especialidad', 'cargo', 'specialty'],
        'color' => ['color'],
        'services' => ['servicios', 'servicios que atiende'],
        'consent' => ['acepta whatsapp', 'whatsapp autorizado', 'consentimiento'],
    ];

    public array $errors = [];

    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    public function __construct(protected Business $business) {}

    /** @return array<int, array<string, mixed>> filas con claves normalizadas */
    public function read(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);

        if ($reader instanceof Csv) {
            $reader->setDelimiter(null); // detecta coma o punto y coma
            $reader->setInputEncoding(Csv::GUESS_ENCODING);
        }

        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();
        $raw = $sheet->toArray(null, true, false, false);

        if (count($raw) < 2) {
            return [];
        }

        $headers = array_map(fn ($h) => $this->field((string) $h), array_shift($raw));
        $rows = [];

        foreach (array_slice($raw, 0, self::MAX_ROWS) as $line) {
            if (count(array_filter($line, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($headers as $i => $field) {
                if ($field) {
                    $row[$field] = is_string($line[$i] ?? null) ? trim($line[$i]) : ($line[$i] ?? null);
                }
            }
            $rows[] = $row;
        }

        return $rows;
    }

    protected function field(string $header): ?string
    {
        $h = Str::of($header)->ascii()->lower()->replaceMatches('/[^a-z0-9 \-]/', '')->squish()->toString();

        foreach (self::ALIASES as $field => $aliases) {
            if (in_array($h, $aliases, true)) {
                return $field;
            }
        }

        return null;
    }

    public function customers(array $rows): static
    {
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $phone = Phone::normalize((string) ($row['phone'] ?? ''));

            if (! $phone || blank($row['name'] ?? null)) {
                $this->errors[] = "Fila {$line}: falta el nombre o el teléfono no es de El Salvador.";

                continue;
            }

            $customer = Customer::withoutGlobalScopes()->firstOrNew(['business_id' => $this->business->id, 'phone' => $phone]);
            $isNew = ! $customer->exists;
            $customer->name = Str::limit((string) $row['name'], 120, '');
            $customer->email = filter_var($row['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: $customer->email;
            $customer->notes = $row['notes'] ?? $customer->notes;

            if ($this->truthy($row['consent'] ?? null) && ! $customer->whatsapp_consent_at) {
                $customer->whatsapp_consent_at = now();
            }

            $customer->save();
            $isNew ? $this->created++ : $this->updated++;
        }

        return $this;
    }

    public function staff(array $rows): static
    {
        $limits = app(PlanLimitService::class);
        $services = Service::withoutGlobalScopes()->where('business_id', $this->business->id)->get();

        foreach ($rows as $i => $row) {
            $line = $i + 2;

            if (blank($row['name'] ?? null)) {
                $this->errors[] = "Fila {$line}: falta el nombre.";

                continue;
            }

            $staff = Staff::withoutGlobalScopes()->firstOrNew(['business_id' => $this->business->id, 'name' => trim($row['name'])]);
            $isNew = ! $staff->exists;

            if ($isNew && ! $limits->canAddStaff($this->business)) {
                $this->errors[] = "Fila {$line}: su plan ya llegó al límite de profesionales ({$row['name']}).";

                continue;
            }

            $staff->specialty = $row['specialty'] ?? $staff->specialty;
            if (preg_match('/^#?[0-9a-f]{6}$/i', (string) ($row['color'] ?? ''))) {
                $staff->color = '#'.ltrim($row['color'], '#');
            }
            $staff->save();

            if (filled($row['services'] ?? null)) {
                $names = collect(preg_split('/[,;|]/', (string) $row['services']))->map(fn ($n) => Str::lower(trim($n)))->filter();
                $staff->services()->syncWithoutDetaching($services->filter(fn ($s) => $names->contains(Str::lower($s->name)))->pluck('id'));
            }

            $isNew ? $this->created++ : $this->updated++;
        }

        return $this;
    }

    /** Citas históricas o futuras traídas de otro sistema. No envían mensajes. */
    public function appointments(array $rows): static
    {
        $tz = $this->business->timezone;
        $services = Service::withoutGlobalScopes()->where('business_id', $this->business->id)->get();
        $staff = Staff::withoutGlobalScopes()->where('business_id', $this->business->id)->get();
        $find = fn ($list, $name) => $list->first(fn ($m) => Str::lower(Str::ascii($m->name)) === Str::lower(Str::ascii(trim((string) $name))));

        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $phone = Phone::normalize((string) ($row['phone'] ?? ''));
            $service = $find($services, $row['service'] ?? '');
            $member = $find($staff, $row['staff'] ?? '');
            $start = $this->dateTime($row['date'] ?? null, $row['time'] ?? null, $tz);

            $problem = match (true) {
                blank($row['name'] ?? null) || ! $phone => 'falta el cliente o su teléfono de El Salvador',
                ! $service => 'no existe el servicio «'.($row['service'] ?? '').'»',
                ! $member => 'no existe el profesional «'.($row['staff'] ?? '').'»',
                ! $start => 'la fecha u hora no se entiende (use 25/12/2026 y 9:30)',
                default => null,
            };

            if ($problem) {
                $this->errors[] = "Fila {$line}: {$problem}.";

                continue;
            }

            try {
                DB::transaction(function () use ($row, $phone, $service, $member, $start) {
                    $customer = Customer::withoutGlobalScopes()->firstOrCreate(
                        ['business_id' => $this->business->id, 'phone' => $phone],
                        ['name' => Str::limit((string) $row['name'], 120, '')],
                    );
                    $end = $start->addMinutes($service->durationFor($member));

                    Appointment::withoutGlobalScopes()->create([
                        'business_id' => $this->business->id,
                        'customer_id' => $customer->id,
                        'staff_id' => $member->id,
                        'service_id' => $service->id,
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'blocked_until' => $end->addMinutes($service->buffer_minutes),
                        'status' => $this->status($row['status'] ?? null, $start),
                        'source' => AppointmentSource::Panel,
                        'price' => is_numeric($row['price'] ?? null) ? $row['price'] : $service->priceFor($member),
                        'notes' => $row['notes'] ?? null,
                        'created_by' => auth()->id(),
                    ]);

                    if ($this->status($row['status'] ?? null, $start) === AppointmentStatus::NoShow) {
                        $customer->increment('no_show_count');
                    }
                });
                $this->created++;
            } catch (QueryException $e) {
                $this->errors[] = $e->getCode() === '23P01'
                    ? "Fila {$line}: choca con otra cita de {$member->name} a esa hora."
                    : "Fila {$line}: no se pudo guardar.";
            }
        }

        return $this;
    }

    protected function status(?string $value, CarbonImmutable $start): AppointmentStatus
    {
        $v = Str::of((string) $value)->ascii()->lower()->toString();

        return match (true) {
            str_contains($v, 'cancel') => AppointmentStatus::Cancelled,
            str_contains($v, 'no asist') || str_contains($v, 'falt') => AppointmentStatus::NoShow,
            str_contains($v, 'complet') || str_contains($v, 'atend') => AppointmentStatus::Completed,
            str_contains($v, 'por confirmar') || str_contains($v, 'pendient') || str_contains($v, 'esperando') => AppointmentStatus::Pending,
            str_contains($v, 'confirm') => AppointmentStatus::Confirmed,
            $v === '' && $start->isPast() => AppointmentStatus::Completed,
            default => AppointmentStatus::Pending,
        };
    }

    protected function dateTime(mixed $date, mixed $time, string $tz): ?CarbonImmutable
    {
        try {
            $day = match (true) {
                is_numeric($date) => CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $date))->format('Y-m-d'),
                preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})#', (string) $date, $m) === 1 => sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]),
                preg_match('#^\d{4}-\d{2}-\d{2}#', (string) $date) === 1 => substr((string) $date, 0, 10),
                default => null,
            };

            if (! $day) {
                return null;
            }

            if (is_numeric($time)) {
                $minutes = (int) round(fmod((float) $time, 1) * 1440);
                $clock = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            } elseif (preg_match('/(\d{1,2}):(\d{2})\s*([ap])?/i', str_replace(['.', ' m'], '', (string) $time), $m)) {
                $h = (int) $m[1];
                if (isset($m[3]) && strtolower($m[3]) === 'p' && $h < 12) {
                    $h += 12;
                }
                if (isset($m[3]) && strtolower($m[3]) === 'a' && $h === 12) {
                    $h = 0;
                }
                $clock = sprintf('%02d:%02d', $h, $m[2]);
            } else {
                return null;
            }

            return CarbonImmutable::parse("{$day} {$clock}", $tz);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function truthy(mixed $v): bool
    {
        return in_array(Str::of((string) $v)->ascii()->lower()->toString(), ['si', 'sí', 'yes', '1', 'true', 'x'], true);
    }

    /** Plantillas con los encabezados correctos. */
    public static function templateColumns(string $type): array
    {
        return match ($type) {
            'customers' => ['Nombre', 'Teléfono', 'Correo', 'Notas', 'Acepta WhatsApp'],
            'appointments' => ['Fecha', 'Hora', 'Cliente', 'Teléfono', 'Servicio', 'Profesional', 'Estado', 'Precio', 'Notas'],
            'staff' => ['Nombre', 'Especialidad', 'Color', 'Servicios'],
        };
    }

    public static function templateExample(string $type): array
    {
        return match ($type) {
            'customers' => ['María José Rivas', '7000-1234', 'maria@correo.com', 'Alérgica a la penicilina', 'Sí'],
            'appointments' => ['15/12/2026', '9:30', 'María José Rivas', '7000-1234', 'Limpieza dental', 'Dra. Carolina Menjívar', 'Pendiente', '35', ''],
            'staff' => ['Dr. Luis Hernández', 'Ortodoncia', '#7C3AED', 'Consulta y diagnóstico, Control de ortodoncia'],
        };
    }
}
