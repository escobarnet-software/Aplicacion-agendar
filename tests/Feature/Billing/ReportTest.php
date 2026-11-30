<?php

use App\Enums\AppointmentStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Filament\App\Widgets\BusinessStats;
use App\Filament\App\Widgets\RecoveredAppointments;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\MessageLog;
use App\Services\PlatformMetrics;
use App\Services\ReportService;
use App\Services\SubscriptionService;
use Filament\Facades\Filament;
use Livewire\Livewire;

/** Crea citas ya atendidas: $noShows faltan; con o sin recordatorio enviado. */
function pastAppointments($business, $staff, $service, int $total, int $noShows, bool $reminder, string $from): void
{
    $customer = Customer::withoutGlobalScopes()->firstOrCreate(['business_id' => $business->id, 'phone' => '+50370004444'], ['name' => 'C']);
    $start = sv($from);

    for ($i = 0; $i < $total; $i++) {
        $s = $start->addHours($i);
        $a = Appointment::withoutGlobalScopes()->create([
            'business_id' => $business->id, 'customer_id' => $customer->id, 'staff_id' => $staff->id, 'service_id' => $service->id,
            'starts_at' => $s, 'ends_at' => $s->addMinutes(30), 'price' => 20,
            'status' => $i < $noShows ? AppointmentStatus::NoShow : AppointmentStatus::Completed,
        ]);

        if ($reminder) {
            MessageLog::withoutGlobalScopes()->create([
                'business_id' => $business->id, 'appointment_id' => $a->id, 'template' => MessageTemplate::Reminder24h, 'status' => MessageStatus::Delivered,
            ]);
        }
    }
}

beforeEach(function () {
    $this->business = business();
    $this->staff = staffMember($this->business, days: [0, 1, 2, 3, 4, 5, 6]);
    $this->service = service($this->business, 30, 0, [$this->staff]);
});

it('calcula las citas recuperadas comparando la inasistencia con y sin recordatorio', function () {
    // Antes: 40 citas sin recordatorio, 8 faltaron (20 %).
    pastAppointments($this->business, $this->staff, $this->service, 40, 8, false, '2026-09-01 00:00');
    // Este mes: 30 citas con recordatorio, 1 faltó. Sin recordatorio se esperaban 6.
    pastAppointments($this->business, $this->staff, $this->service, 30, 1, true, '2026-12-01 00:00');

    $r = ReportService::for($this->business)->recovered();

    expect($r['method'])->toBe('comparacion')
        ->and($r['count'])->toBe(5)
        ->and($r['value'])->toBe(100.0)
        ->and(round($r['rate_without'], 2))->toBe(0.2);
});

it('sin historial suficiente cuenta las cancelaciones por WhatsApp con anticipación', function () {
    $customer = Customer::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'phone' => '+50370005555', 'name' => 'C']);
    foreach (['2026-12-09 09:00' => 20, '2026-12-09 10:00' => 2] as $at => $hoursBefore) {
        Appointment::withoutGlobalScopes()->create([
            'business_id' => $this->business->id, 'customer_id' => $customer->id, 'staff_id' => $this->staff->id, 'service_id' => $this->service->id,
            'starts_at' => sv($at), 'ends_at' => sv($at)->addMinutes(30), 'price' => 25, 'status' => AppointmentStatus::Cancelled,
            'cancelled_via' => 'whatsapp', 'cancelled_at' => sv($at)->subHours($hoursBefore),
        ]);
    }

    $r = ReportService::for($this->business)->recovered();

    expect($r['method'])->toBe('cancelaciones')->and($r['count'])->toBe(1)->and($r['value'])->toBe(25.0);
});

it('suma ingresos estimados por servicio y por profesional', function () {
    pastAppointments($this->business, $this->staff, $this->service, 3, 1, false, '2026-12-02 00:00');

    $byService = ReportService::for($this->business)->revenueBy('service');
    expect($byService->first()['total'])->toBe(40.0)->and($byService->first()['appointments'])->toBe(2);

    expect(ReportService::for($this->business)->revenueBy('staff')->first()['name'])->toBe($this->staff->name);
});

it('el MRR suma solo los negocios con plan pagado vigente', function () {
    $paying = business();
    app(SubscriptionService::class)->recordPayment($paying, $paying->plan, 35, 'efectivo');
    business(['trial_ends_at' => now()->addDays(5)]); // en prueba: no cuenta

    expect(app(PlatformMetrics::class)->mrr())->toBe(35.0);
});

it('detecta negocios en riesgo sin citas en 7 días', function () {
    $metrics = app(PlatformMetrics::class);
    expect($metrics->atRisk()->pluck('id'))->toContain($this->business->id);

    pastAppointments($this->business, $this->staff, $this->service, 1, 0, false, '2026-12-08 09:00');
    expect($metrics->atRisk()->pluck('id'))->not->toContain($this->business->id);
});

it('el dashboard del negocio carga con sus reportes', function () {
    $this->actingAs(user($this->business));
    pastAppointments($this->business, $this->staff, $this->service, 5, 1, true, '2026-12-01 00:00');

    $this->get('/app/'.$this->business->slug)->assertOk();

    Filament::setCurrentPanel('app');
    Filament::setTenant($this->business);
    Livewire::test(RecoveredAppointments::class)->assertSee('le ayudó a recuperar');
    Livewire::test(BusinessStats::class)->assertSee('Citas este mes');
});
