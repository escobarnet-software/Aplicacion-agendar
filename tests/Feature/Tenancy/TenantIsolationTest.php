<?php

use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\MessageUsage;
use App\Models\Service;
use App\Models\Staff;
use App\Models\SubscriptionPayment;
use App\Models\TimeOff;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WorkingHour;

/**
 * Regla crítica: ningún usuario puede ver ni tocar datos de otro negocio.
 * Se arma un escenario completo para dos negocios y se verifica cada modelo.
 */
function fullTenant(): array
{
    $business = business();
    $staff = staffMember($business, days: [2]);
    $service = service($business, 30, 0, [$staff]);
    $customer = Customer::withoutGlobalScopes()->create(['business_id' => $business->id, 'name' => 'Cliente', 'phone' => '+5037'.random_int(1000000, 9999999)]);
    $appointment = Appointment::withoutGlobalScopes()->create([
        'business_id' => $business->id, 'customer_id' => $customer->id, 'staff_id' => $staff->id, 'service_id' => $service->id,
        'starts_at' => sv('2026-12-08 09:00'), 'ends_at' => sv('2026-12-08 09:30'),
    ]);
    TimeOff::withoutGlobalScopes()->create(['business_id' => $business->id, 'staff_id' => null, 'starts_at' => now(), 'ends_at' => now()->addDay()]);
    MessageLog::withoutGlobalScopes()->create(['business_id' => $business->id, 'appointment_id' => $appointment->id, 'template' => MessageTemplate::Reminder24h, 'status' => MessageStatus::Sent]);
    MessageUsage::withoutGlobalScopes()->create(['business_id' => $business->id, 'period' => '2026-12', 'sent' => 3]);
    SubscriptionPayment::withoutGlobalScopes()->create(['business_id' => $business->id, 'amount' => 35, 'method' => 'efectivo', 'period_start' => '2026-12-01', 'period_end' => '2026-12-31']);
    WhatsappAccount::withoutGlobalScopes()->create(['business_id' => $business->id, 'phone_number_id' => (string) random_int(10 ** 14, 10 ** 15), 'access_token' => 'x']);

    return compact('business', 'staff', 'service', 'customer', 'appointment');
}

$models = [
    'Staff' => Staff::class,
    'Service' => Service::class,
    'Customer' => Customer::class,
    'Appointment' => Appointment::class,
    'WorkingHour' => WorkingHour::class,
    'TimeOff' => TimeOff::class,
    'MessageLog' => MessageLog::class,
    'MessageUsage' => MessageUsage::class,
    'SubscriptionPayment' => SubscriptionPayment::class,
    'WhatsappAccount' => WhatsappAccount::class,
];

beforeEach(function () {
    $this->a = fullTenant();
    $this->b = fullTenant();
});

it('un usuario autenticado solo ve los registros de su negocio: :dataset', function (string $model) {
    $this->actingAs(user($this->a['business'], UserRole::Owner));

    $ids = $model::query()->pluck('business_id')->unique()->values()->all();

    expect($ids)->toBe([$this->a['business']->id]);

    $foreign = $model::withoutGlobalScopes()->where('business_id', $this->b['business']->id)->first();
    expect($model::find($foreign->id))->toBeNull();
})->with($models);

it('el negocio activo (panel o página pública) filtra cada modelo: :dataset', function (string $model) {
    asTenant($this->b['business']);

    expect($model::query()->pluck('business_id')->unique()->values()->all())->toBe([$this->b['business']->id]);
})->with($models);

it('un usuario sin negocio no ve nada: :dataset', function (string $model) {
    $orphan = User::create(['name' => 'X', 'email' => 'x@x.test', 'password' => 'password123', 'role' => UserRole::Owner]);
    $this->actingAs($orphan);

    expect($model::query()->count())->toBe(0);
})->with($models);

it('el súper administrador ve todos los negocios', function () {
    $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@a.test', 'password' => 'password123', 'role' => UserRole::SuperAdmin]));

    expect(Appointment::query()->count())->toBe(2);
});

it('los registros nuevos toman el negocio del usuario automáticamente', function () {
    $this->actingAs(user($this->a['business']));

    $service = Service::create(['name' => 'Nuevo', 'duration_minutes' => 30, 'price' => 10]);

    expect($service->business_id)->toBe($this->a['business']->id);
});

it('las políticas niegan acceso a registros de otro negocio', function () {
    $owner = user($this->a['business'], UserRole::Owner);

    foreach (['appointment', 'customer', 'service', 'staff'] as $key) {
        $record = $this->b[$key];
        expect($owner->can('view', $record))->toBeFalse()
            ->and($owner->can('update', $record))->toBeFalse()
            ->and($owner->can('delete', $record))->toBeFalse();
    }

    expect($owner->can('update', user($this->b['business'])))->toBeFalse();
});

it('no puede abrir el panel de otro negocio', function () {
    $this->actingAs(user($this->a['business']));

    $this->get('/app/'.$this->b['business']->slug)->assertNotFound();
    $this->get('/app/'.$this->a['business']->slug)->assertOk();
});

it('no puede abrir por URL directa una cita de otro negocio', function () {
    $this->actingAs(user($this->a['business']));
    $slug = $this->a['business']->slug;

    $this->get("/app/{$slug}/citas/{$this->b['appointment']->id}")->assertNotFound();
    $this->get("/app/{$slug}/clientes/{$this->b['customer']->id}")->assertNotFound();
    $this->get("/app/{$slug}/profesionales/{$this->b['staff']->id}/editar")->assertNotFound();
    $this->get("/app/{$slug}/citas/{$this->a['appointment']->id}")->assertOk();
});

it('un dueño no puede entrar al panel de súper administrador', function () {
    $this->actingAs(user($this->a['business']));

    $this->get('/admin')->assertForbidden();
});
