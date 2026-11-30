<?php

use App\Enums\SubscriptionState;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\SubscriptionExpiring;
use App\Services\PlanLimitService;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Notification;
use STS\FilamentImpersonate\Events\EnterImpersonation;

beforeEach(function () {
    $this->subs = app(SubscriptionService::class);
});

it('calcula el estado de la suscripción en cada etapa', function () {
    $b = business(['trial_ends_at' => now()->addDays(3)]);
    expect($this->subs->state($b))->toBe(SubscriptionState::Trial)
        ->and($b->isWritable())->toBeTrue();

    $this->travel(5)->days();
    expect($this->subs->state($b->fresh()))->toBe(SubscriptionState::Grace)
        ->and($b->fresh()->isWritable())->toBeTrue();

    $this->travel(4)->days(); // 3 + 5 de gracia superados
    expect($this->subs->state($b->fresh()))->toBe(SubscriptionState::ReadOnly)
        ->and($b->fresh()->isWritable())->toBeFalse();
});

it('registrar un pago activa el plan y extiende desde el fin del período vigente', function () {
    $b = business();
    $plan = $b->plan;

    $first = $this->subs->recordPayment($b, $plan, 35, 'transferencia', 1, 'BAC-1');
    expect($this->subs->state($b->fresh()))->toBe(SubscriptionState::Active)
        ->and($first->period_start->toDateString())->toBe('2026-12-07')
        ->and($first->period_end->toDateString())->toBe('2027-01-06');

    $second = $this->subs->recordPayment($b->fresh(), $plan, 70, 'efectivo', 2);
    expect($second->period_start->toDateString())->toBe('2027-01-07')
        ->and($second->period_end->toDateString())->toBe('2027-03-06')
        ->and(AuditLog::where('action', 'pago.registrado')->count())->toBe(2);
});

it('un pago a un negocio vencido arranca hoy', function () {
    $b = business(['trial_ends_at' => now()->subDays(20)]);
    expect($b->isWritable())->toBeFalse();

    $p = $this->subs->recordPayment($b, $b->plan, 35, 'efectivo');

    expect($p->period_start->toDateString())->toBe('2026-12-07')
        ->and($b->fresh()->isWritable())->toBeTrue();
});

it('suspender y reactivar queda en la bitácora y nunca borra datos', function () {
    $b = business();
    staffMember($b);

    $this->subs->suspend($b, 'Falta de pago');
    expect($this->subs->state($b->fresh()))->toBe(SubscriptionState::Suspended)
        ->and($b->staff()->withoutGlobalScopes()->count())->toBe(1);

    $this->subs->reactivate($b->fresh());
    expect($this->subs->state($b->fresh()))->toBe(SubscriptionState::Trial)
        ->and(AuditLog::pluck('action')->all())->toBe(['negocio.suspendido', 'negocio.reactivado']);
});

it('respeta el límite de profesionales del plan', function () {
    $b = business();
    $b->plan->update(['max_staff' => 2]);
    $limits = app(PlanLimitService::class);

    staffMember($b);
    expect($limits->canAddStaff($b->fresh()))->toBeTrue();

    staffMember($b);
    expect($limits->canAddStaff($b->fresh()))->toBeFalse();
});

it('el cambio de precio de un plan se refleja en la landing', function () {
    $b = business();
    $b->plan->update(['monthly_price' => 27, 'is_active' => true, 'name' => 'Pro']);

    $this->get('/')->assertOk()->assertSee('$27');
});

it('el súper administrador entra al panel y ve los negocios', function () {
    business(['name' => 'Barbería de Prueba']);
    $admin = User::create(['name' => 'Admin', 'email' => 'admin@prueba.test', 'password' => 'password123', 'role' => UserRole::SuperAdmin, 'email_verified_at' => now()]);

    $this->actingAs($admin);
    $this->get('/admin')->assertOk();
    $this->get('/admin/negocios')->assertOk()->assertSee('Barbería de Prueba');
    $this->get('/admin/planes')->assertOk();
    $this->get('/admin/pagos')->assertOk();
    $this->get('/admin/bitacora')->assertOk();
});

it('entrar como un negocio para dar soporte queda registrado', function () {
    $b = business();
    $owner = user($b);
    $admin = User::create(['name' => 'Admin', 'email' => 'admin@prueba.test', 'password' => 'password123', 'role' => UserRole::SuperAdmin]);

    expect($admin->canImpersonate())->toBeTrue()
        ->and($owner->canBeImpersonated())->toBeTrue()
        ->and($owner->canImpersonate())->toBeFalse()
        ->and($admin->canBeImpersonated())->toBeFalse();

    $this->actingAs($admin);
    event(new EnterImpersonation($admin, $owner));

    $log = AuditLog::sole();
    expect($log->action)->toBe('soporte.entrar_como')
        ->and($log->business_id)->toBe($b->id);
});

it('avisa a los dueños cuya prueba vence en 3 días', function () {
    Notification::fake();
    $b = business(['trial_ends_at' => now()->addDays(3)->endOfDay()]);
    $owner = user($b);
    $other = business(['trial_ends_at' => now()->addDays(10)]);
    user($other);

    $this->artisan('suscripciones:avisar')->assertSuccessful();

    Notification::assertSentTo($owner, SubscriptionExpiring::class);
    Notification::assertCount(1);
});
