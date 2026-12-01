<?php

use App\Actions\BookAppointment;
use App\Actions\CancelAppointment;
use App\Actions\MarkAppointmentOutcome;
use App\Actions\RescheduleAppointment;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Jobs\SendAppointmentMessage;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Staff;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    $this->business = business();
    $this->staff = staffMember($this->business);
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $this->book = fn (string $at, ?Staff $staff = null, string $phone = '7000-1111', AppointmentSource $source = AppointmentSource::PublicPage) => app(BookAppointment::class)->handle(
        $this->business, $this->service, $staff ?? $this->staff, sv($at),
        ['name' => 'Ana López', 'phone' => $phone, 'whatsapp_consent' => true], $source,
    );
});

it('reserva una cita, crea el cliente en E.164 y encola la confirmación', function () {
    $appointment = ($this->book)('2026-12-08 09:00');

    expect($appointment->status)->toBe(AppointmentStatus::Pending)
        ->and($appointment->starts_at->equalTo(sv('2026-12-08 09:00')))->toBeTrue()
        ->and($appointment->ends_at->equalTo(sv('2026-12-08 09:30')))->toBeTrue()
        ->and($appointment->public_token)->toHaveLength(40)
        ->and((string) $appointment->price)->toBe('25.00')
        ->and($appointment->customer->phone)->toBe('+50370001111')
        ->and($appointment->customer->whatsapp_consent_at)->not->toBeNull();

    Queue::assertPushed(SendAppointmentMessage::class);
});

it('guarda la hora en UTC y la muestra en hora de El Salvador', function () {
    $appointment = ($this->book)('2026-12-08 09:00');

    expect(DB::table('appointments')->where('id', $appointment->id)->value('starts_at'))->toStartWith('2026-12-08 15:00:00')
        ->and($appointment->fresh()->localStart()->format('H:i'))->toBe('09:00');
});

it('no permite dos citas del mismo profesional a la misma hora', function () {
    ($this->book)('2026-12-08 09:00');
    ($this->book)('2026-12-08 09:15', phone: '7000-2222');
})->throws(SlotUnavailableException::class);

it('reutiliza el cliente si ya existe con ese teléfono', function () {
    ($this->book)('2026-12-08 09:00', phone: '7000-1111');
    ($this->book)('2026-12-08 10:00', phone: '+503 7000 1111');

    expect(Customer::withoutGlobalScopes()->count())->toBe(1);
});

it('no permite reservar fuera del horario del profesional', function () {
    ($this->book)('2026-12-08 18:00');
})->throws(SlotUnavailableException::class);

it('la base de datos bloquea traslapes aunque se salte la validación', function () {
    $first = ($this->book)('2026-12-08 09:00');

    Appointment::withoutGlobalScopes()->create([
        'business_id' => $this->business->id,
        'customer_id' => $first->customer_id,
        'staff_id' => $this->staff->id,
        'service_id' => $this->service->id,
        'starts_at' => sv('2026-12-08 09:10'),
        'ends_at' => sv('2026-12-08 09:40'),
    ]);
})->throws(QueryException::class, 'appointments_no_overlap');

it('permite citas contiguas y citas sobre una cancelada', function () {
    $first = ($this->book)('2026-12-08 09:00');
    ($this->book)('2026-12-08 09:30', phone: '7000-2222');

    app(CancelAppointment::class)->handle($first, 'panel');
    $again = ($this->book)('2026-12-08 09:00', phone: '7000-3333');

    expect($again->exists)->toBeTrue();
});

it('asigna profesional automáticamente cuando el cliente elige "cualquiera"', function () {
    $second = staffMember($this->business);
    $this->service->staff()->attach($second->id);

    ($this->book)('2026-12-08 09:00');
    $auto = app(BookAppointment::class)->handle(
        $this->business, $this->service->fresh(), null, sv('2026-12-08 09:00'),
        ['name' => 'Luis', 'phone' => '7000-4444'], AppointmentSource::PublicPage,
    );

    expect($auto->staff_id)->toBe($second->id);
});

it('reprograma validando choques e ignorando la propia cita', function () {
    $a = ($this->book)('2026-12-08 09:00');
    ($this->book)('2026-12-08 11:00', phone: '7000-2222');

    // Mover 15 minutos sobre sí misma es válido; si la mueve el negocio, queda confirmada.
    $moved = app(RescheduleAppointment::class)->handle($a, sv('2026-12-08 09:15'));
    expect($moved->localStart()->format('H:i'))->toBe('09:15')
        ->and($moved->status)->toBe(AppointmentStatus::Confirmed);

    app(RescheduleAppointment::class)->handle($a, sv('2026-12-08 10:45'));
})->throws(SlotUnavailableException::class);

it('si el cliente reprograma, vuelve a ser solicitud y se reinician los recordatorios', function () {
    $this->business->update(['settings' => ['min_notice_minutes' => 0]]);
    $a = ($this->book)('2026-12-08 09:00');
    $a->forceFill(['status' => AppointmentStatus::Confirmed, 'confirmed_at' => now(), 'reminder_24h_sent_at' => now(), 'attendance_ack_at' => now()])->save();

    $moved = app(RescheduleAppointment::class)->handle($a, sv('2026-12-09 09:00'), enforceBookingRules: true);

    expect($moved->status)->toBe(AppointmentStatus::Pending)
        ->and($moved->confirmed_at)->toBeNull()
        ->and($moved->reminder_24h_sent_at)->toBeNull()
        ->and($moved->attendance_ack_at)->toBeNull();
});

it('lleva la cuenta de inasistencias del cliente', function () {
    $a = ($this->book)('2026-12-07 09:00', source: AppointmentSource::Panel);

    app(MarkAppointmentOutcome::class)->handle($a, AppointmentStatus::NoShow);
    expect($a->customer->fresh()->no_show_count)->toBe(1);

    // Corregir a "completada" descuenta la inasistencia.
    app(MarkAppointmentOutcome::class)->handle($a->fresh(), AppointmentStatus::Completed);
    expect($a->customer->fresh()->no_show_count)->toBe(0);
});

it('un negocio vencido no puede reservar', function () {
    $this->business->update(['trial_ends_at' => now()->subDays(10)]);
    $this->business->refresh();

    ($this->book)('2026-12-08 09:00');
})->throws(BusinessReadOnlyException::class);

it('desde la página pública respeta la anticipación mínima; desde el panel no', function () {
    $this->travelTo(sv('2026-12-08 08:50'));
    $this->business->update(['settings' => ['min_notice_minutes' => 120, 'slot_interval' => 30]]);
    $this->business->refresh();

    $panel = ($this->book)('2026-12-08 09:30', source: AppointmentSource::Panel);
    expect($panel->exists)->toBeTrue();

    ($this->book)('2026-12-08 10:00', phone: '7000-5555');
})->throws(SlotUnavailableException::class);
