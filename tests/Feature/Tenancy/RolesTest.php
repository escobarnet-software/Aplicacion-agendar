<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;

beforeEach(function () {
    $this->business = business();
    $this->slug = $this->business->slug;
    $this->owner = user($this->business, UserRole::Owner);
    $this->reception = user($this->business, UserRole::Receptionist);
    $this->proUser = user($this->business, UserRole::Professional);

    $this->mine = staffMember($this->business, days: [2], attrs: ['user_id' => $this->proUser->id]);
    $this->other = staffMember($this->business, days: [2]);
    $service = service($this->business, 30, 0, [$this->mine, $this->other]);
    $customer = Customer::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'name' => 'C', 'phone' => '+50370000001']);

    $make = fn ($staff) => Appointment::withoutGlobalScopes()->create([
        'business_id' => $this->business->id, 'customer_id' => $customer->id, 'staff_id' => $staff->id,
        'service_id' => $service->id, 'starts_at' => sv('2026-12-08 09:00'), 'ends_at' => sv('2026-12-08 09:30'),
    ]);
    $this->myAppointment = $make($this->mine);
    $this->otherAppointment = $make($this->other);
});

it('el profesional solo ve su propia agenda', function () {
    expect($this->proUser->can('view', $this->myAppointment))->toBeTrue()
        ->and($this->proUser->can('view', $this->otherAppointment))->toBeFalse()
        ->and($this->proUser->can('viewAny', Customer::class))->toBeFalse();

    $this->actingAs($this->proUser)
        ->get("/app/{$this->slug}/citas/{$this->otherAppointment->id}")
        ->assertNotFound();
});

it('la recepcionista gestiona toda la agenda pero no la configuración ni la facturación', function () {
    expect($this->reception->can('update', $this->otherAppointment))->toBeTrue()
        ->and($this->reception->can('viewAny', Customer::class))->toBeTrue()
        ->and($this->reception->can('viewAny', Service::class))->toBeFalse();

    $this->actingAs($this->reception);
    $this->get("/app/{$this->slug}/agenda")->assertOk();
    $this->get("/app/{$this->slug}/configuracion")->assertForbidden();
    $this->get("/app/{$this->slug}/mi-plan")->assertForbidden();
    $this->get("/app/{$this->slug}/servicios")->assertForbidden();
    $this->get("/app/{$this->slug}/equipo")->assertForbidden();
});

it('el dueño accede a todo su negocio', function () {
    $this->actingAs($this->owner);

    foreach (['agenda', 'citas', 'clientes', 'servicios', 'profesionales', 'cierres', 'equipo', 'configuracion', 'whatsapp', 'mi-plan'] as $page) {
        $this->get("/app/{$this->slug}/{$page}")->assertOk();
    }
});

it('nadie puede editar cuando la suscripción está vencida', function () {
    $this->business->update(['trial_ends_at' => now()->subDays(30)]);
    $owner = $this->owner->fresh();

    expect($owner->can('view', $this->myAppointment))->toBeTrue()
        ->and($owner->can('update', $this->myAppointment))->toBeFalse()
        ->and($owner->can('create', Appointment::class))->toBeFalse();
});

it('lleva al dueño al asistente si no terminó la configuración inicial', function () {
    $this->business->update(['onboarded_at' => null]);

    $this->actingAs($this->owner)
        ->get("/app/{$this->slug}")
        ->assertRedirect("/app/{$this->slug}/configuracion-inicial");
});
