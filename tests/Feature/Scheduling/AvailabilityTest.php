<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\TimeOff;
use App\Services\AvailabilityService;

function times(array $slots): array
{
    return array_column($slots, 'time');
}

function bookRaw($business, $staff, $service, string $start, int $minutes, string $status = 'pendiente', int $buffer = 0): Appointment
{
    $customer = Customer::withoutGlobalScopes()->firstOrCreate(
        ['business_id' => $business->id, 'phone' => '+50370009999'],
        ['name' => 'Cliente'],
    );

    return Appointment::withoutGlobalScopes()->create([
        'business_id' => $business->id,
        'customer_id' => $customer->id,
        'staff_id' => $staff->id,
        'service_id' => $service->id,
        'starts_at' => sv($start),
        'ends_at' => sv($start)->addMinutes($minutes),
        'blocked_until' => sv($start)->addMinutes($minutes + $buffer),
        'status' => $status,
    ]);
}

beforeEach(function () {
    $this->business = business();
    $this->staff = staffMember($this->business);
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $this->availability = app(AvailabilityService::class);
});

it('ofrece horarios dentro del horario laboral y respeta la duración', function () {
    $slots = times($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-08'));

    expect($slots)->toHaveCount(18)
        ->and($slots[0])->toBe('08:00')
        ->and(end($slots))->toBe('16:30'); // 16:30 + 30 min = 17:00
});

it('no ofrece horarios los días que no trabaja', function () {
    // Domingo 13 de diciembre
    expect($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-13'))->toBeEmpty();
});

it('excluye citas existentes y su tiempo de preparación', function () {
    $withBuffer = service($this->business, 30, 15, [$this->staff]);
    bookRaw($this->business, $this->staff, $withBuffer, '2026-12-08 09:00', 30, buffer: 15);

    $slots = times($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-08'));

    // 9:00–9:45 ocupado (30 min + 15 de preparación): 8:30 termina a las 9:00 y sí cabe.
    expect($slots)->toContain('08:30')
        ->not->toContain('09:00')
        ->not->toContain('09:30')
        ->toContain('10:00');
});

it('el tiempo de preparación del servicio nuevo no puede pisar la siguiente cita', function () {
    $withBuffer = service($this->business, 30, 15, [$this->staff]);
    bookRaw($this->business, $this->staff, $this->service, '2026-12-08 10:00', 30);

    $slots = times($this->availability->slotsForDay($this->business, $withBuffer, $this->staff, '2026-12-08'));

    // 9:30 + 30 + 15 = 10:15 > 10:00 → no cabe. 9:00 + 45 = 9:45 sí.
    expect($slots)->toContain('09:00')->not->toContain('09:30');
});

it('una cita cancelada libera el horario', function () {
    bookRaw($this->business, $this->staff, $this->service, '2026-12-08 09:00', 30, AppointmentStatus::Cancelled->value);

    expect(times($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-08')))->toContain('09:00');
});

it('respeta turnos partidos (almuerzo)', function () {
    $split = staffMember($this->business, [['08:00', '12:00'], ['14:00', '18:00']]);
    $service = service($this->business, 60, 0, [$split]);

    $slots = times($this->availability->slotsForDay($this->business, $service, $split, '2026-12-08'));

    expect($slots)->toContain('11:00')->not->toContain('11:30')->not->toContain('12:00')
        ->not->toContain('13:30')->toContain('14:00')->toContain('17:00')->not->toContain('17:30');
});

it('respeta las ausencias del profesional', function () {
    TimeOff::withoutGlobalScopes()->create([
        'business_id' => $this->business->id,
        'staff_id' => $this->staff->id,
        'starts_at' => sv('2026-12-08 12:00'),
        'ends_at' => sv('2026-12-08 13:00'),
        'reason' => 'almuerzo',
    ]);

    $slots = times($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-08'));

    expect($slots)->toContain('11:30')->not->toContain('12:00')->not->toContain('12:30')->toContain('13:00');
});

it('respeta los cierres de todo el negocio (feriados)', function () {
    TimeOff::withoutGlobalScopes()->create([
        'business_id' => $this->business->id,
        'staff_id' => null,
        'starts_at' => sv('2026-12-08 00:00'),
        'ends_at' => sv('2026-12-09 00:00'),
        'reason' => 'feriado',
    ]);

    expect($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-08'))->toBeEmpty()
        ->and($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-09'))->not->toBeEmpty();
});

it('un cierre de otro negocio no afecta', function () {
    $other = business();
    TimeOff::withoutGlobalScopes()->create([
        'business_id' => $other->id,
        'staff_id' => null,
        'starts_at' => sv('2026-12-08 00:00'),
        'ends_at' => sv('2026-12-09 00:00'),
    ]);

    expect($this->availability->slotsForDay($this->business, $this->service, $this->staff, '2026-12-08'))->not->toBeEmpty();
});

it('aplica la anticipación mínima y el horizonte máximo en la página pública', function () {
    $this->travelTo(sv('2026-12-08 09:10'));
    $this->business->update(['settings' => ['min_notice_minutes' => 120, 'slot_interval' => 30, 'max_days_ahead' => 30]]);

    $today = times($this->availability->slotsForDay($this->business->fresh(), $this->service, $this->staff, '2026-12-08'));

    expect($today[0])->toBe('11:30')
        ->and($this->availability->slotsForDay($this->business->fresh(), $this->service, $this->staff, '2027-02-01'))->toBeEmpty()
        ->and($this->availability->slotsForDay($this->business->fresh(), $this->service, $this->staff, '2026-12-07'))->toBeEmpty();
});

it('con "cualquiera" asigna al profesional con menos citas del día', function () {
    $second = staffMember($this->business);
    $this->service->staff()->attach($second->id);

    bookRaw($this->business, $this->staff, $this->service, '2026-12-08 15:00', 30);

    $slots = $this->availability->slotsForDay($this->business, $this->service->fresh(), null, '2026-12-08');
    $at8 = collect($slots)->firstWhere('time', '08:00');

    expect($at8['staff_id'])->toBe($second->id);

    // A las 15:00 solo está libre el segundo.
    expect(collect($slots)->firstWhere('time', '15:00')['staff_id'])->toBe($second->id);
});

it('no ofrece profesionales inactivos ni que no dan el servicio', function () {
    $inactive = staffMember($this->business, attrs: ['is_active' => false]);
    $this->service->staff()->attach($inactive->id);
    $notOffering = staffMember($this->business);

    expect($this->availability->candidateStaff($this->service->fresh())->pluck('id')->all())->toBe([$this->staff->id])
        ->and($this->availability->slotsForDay($this->business, $this->service, $notOffering, '2026-12-08'))->toBeEmpty();
});

it('isAvailable valida horarios fuera de la cuadrícula', function () {
    bookRaw($this->business, $this->staff, $this->service, '2026-12-08 10:00', 30);

    expect($this->availability->isAvailable($this->staff, $this->service, sv('2026-12-08 09:45')))->toBeFalse()
        ->and($this->availability->isAvailable($this->staff, $this->service, sv('2026-12-08 09:30')))->toBeTrue()
        ->and($this->availability->isAvailable($this->staff, $this->service, sv('2026-12-08 07:45')))->toBeFalse()
        ->and($this->availability->isAvailable($this->staff, $this->service, sv('2026-12-08 16:45')))->toBeFalse();
});
