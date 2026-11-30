<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ScheduleRequest;
use App\Models\Staff;
use App\Models\User;
use App\Models\WorkingHour;
use App\Notifications\ScheduleRequestReviewed;
use App\Notifications\ScheduleRequestSubmitted;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Horarios: el del negocio (fijo) y los personalizados de cada profesional.
 * Los profesionales en modo fijo reciben una copia del horario del negocio
 * en working_hours, así la disponibilidad siempre lee una sola fuente.
 */
class ScheduleService
{
    public const DEFAULT_HOURS = [
        ['day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '17:00'],
        ['day_of_week' => 2, 'starts_at' => '08:00', 'ends_at' => '17:00'],
        ['day_of_week' => 3, 'starts_at' => '08:00', 'ends_at' => '17:00'],
        ['day_of_week' => 4, 'starts_at' => '08:00', 'ends_at' => '17:00'],
        ['day_of_week' => 5, 'starts_at' => '08:00', 'ends_at' => '17:00'],
        ['day_of_week' => 6, 'starts_at' => '08:00', 'ends_at' => '12:00'],
    ];

    public function businessHours(Business $business): array
    {
        return $business->setting('business_hours') ?: self::DEFAULT_HOURS;
    }

    /** Guarda el horario del negocio y lo aplica a todos los profesionales en modo fijo. */
    public function setBusinessHours(Business $business, array $blocks): void
    {
        $blocks = $this->normalize($blocks);
        $business->forceFill(['settings' => array_merge($business->settings ?? [], ['business_hours' => $blocks])])->save();
        $this->syncFixedStaff($business);
    }

    public function syncFixedStaff(Business $business): void
    {
        $hours = $this->businessHours($business);

        Staff::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('schedule_mode', Staff::MODE_FIXED)
            ->each(fn (Staff $s) => $this->replaceHours($s, $hours));
    }

    public function setMode(Staff $staff, string $mode): void
    {
        $staff->forceFill(['schedule_mode' => $mode])->save();

        if ($mode === Staff::MODE_FIXED) {
            $this->replaceHours($staff, $this->businessHours($staff->business()->withoutGlobalScopes()->first()));
        }
    }

    public function replaceHours(Staff $staff, array $blocks): void
    {
        $blocks = $this->normalize($blocks);

        DB::transaction(function () use ($staff, $blocks) {
            WorkingHour::withoutGlobalScopes()->where('staff_id', $staff->id)->delete();

            foreach ($blocks as $b) {
                WorkingHour::withoutGlobalScopes()->create([
                    'business_id' => $staff->business_id,
                    'staff_id' => $staff->id,
                    'day_of_week' => $b['day_of_week'],
                    'starts_at' => $b['starts_at'],
                    'ends_at' => $b['ends_at'],
                ]);
            }
        });
    }

    /** El profesional propone su propio horario; se avisa al dueño. */
    public function propose(Staff $staff, array $blocks, ?string $message, User $by): ScheduleRequest
    {
        $blocks = $this->normalize($blocks);

        ScheduleRequest::withoutGlobalScopes()
            ->where('staff_id', $staff->id)
            ->where('status', ScheduleRequest::PENDING)
            ->update(['status' => ScheduleRequest::REJECTED, 'response' => 'Reemplazada por una propuesta más reciente.', 'reviewed_at' => now()]);

        $request = ScheduleRequest::withoutGlobalScopes()->create([
            'business_id' => $staff->business_id,
            'staff_id' => $staff->id,
            'requested_by' => $by->id,
            'blocks' => $blocks,
            'message' => $message,
        ]);

        User::query()->where('business_id', $staff->business_id)->where('role', 'owner')->where('is_active', true)
            ->get()->each(fn (User $owner) => $owner->notify(new ScheduleRequestSubmitted($request)));

        app(AuditLogger::class)->log('horario.propuesto', $request, ['profesional' => $staff->name], $staff->business()->withoutGlobalScopes()->first());

        return $request;
    }

    public function approve(ScheduleRequest $request, User $owner): void
    {
        DB::transaction(function () use ($request, $owner) {
            $staff = Staff::withoutGlobalScopes()->findOrFail($request->staff_id);
            $staff->forceFill(['schedule_mode' => Staff::MODE_CUSTOM])->save();
            $this->replaceHours($staff, $request->blocks);
            $request->forceFill(['status' => ScheduleRequest::APPROVED, 'reviewed_by' => $owner->id, 'reviewed_at' => now()])->save();
        });

        $this->notifyRequester($request);
        app(AuditLogger::class)->log('horario.aprobado', $request, [], null);
    }

    public function reject(ScheduleRequest $request, User $owner, ?string $reason): void
    {
        $request->forceFill(['status' => ScheduleRequest::REJECTED, 'response' => $reason, 'reviewed_by' => $owner->id, 'reviewed_at' => now()])->save();
        $this->notifyRequester($request);
        app(AuditLogger::class)->log('horario.rechazado', $request, ['motivo' => $reason], null);
    }

    protected function notifyRequester(ScheduleRequest $request): void
    {
        $request->requester?->notify(new ScheduleRequestReviewed($request));
    }

    /** Valida y ordena bloques: día 0–6, hora fin mayor que inicio, sin traslapes. */
    public function normalize(array $blocks): array
    {
        $clean = collect($blocks)
            ->map(fn ($b) => [
                'day_of_week' => (int) $b['day_of_week'],
                'starts_at' => substr((string) $b['starts_at'], 0, 5),
                'ends_at' => substr((string) $b['ends_at'], 0, 5),
            ])
            ->sortBy([['day_of_week', 'asc'], ['starts_at', 'asc']])
            ->values();

        foreach ($clean as $i => $b) {
            if ($b['day_of_week'] < 0 || $b['day_of_week'] > 6 || ! preg_match('/^\d{2}:\d{2}$/', $b['starts_at']) || $b['ends_at'] <= $b['starts_at']) {
                throw new InvalidArgumentException('Revise los horarios: la hora final debe ser después de la inicial.');
            }

            $prev = $clean[$i - 1] ?? null;
            if ($prev && $prev['day_of_week'] === $b['day_of_week'] && $b['starts_at'] < $prev['ends_at']) {
                throw new InvalidArgumentException('Hay dos bloques que se cruzan el mismo día.');
            }
        }

        return $clean->all();
    }

    public static function describe(array $blocks): string
    {
        $names = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 0 => 'Dom'];
        $fmt = fn ($t) => ltrim(substr($t, 0, 5), '0');

        return collect($blocks)->groupBy('day_of_week')
            ->sortKeysUsing(fn ($a, $b) => (($a + 6) % 7) <=> (($b + 6) % 7))
            ->map(fn ($g, $d) => $names[$d].' '.$g->map(fn ($b) => $fmt($b['starts_at']).'–'.$fmt($b['ends_at']))->implode(', '))
            ->implode(' · ') ?: 'Sin horario';
    }
}
