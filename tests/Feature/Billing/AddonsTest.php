<?php

use App\Models\AuditLog;
use App\Models\MessageCredit;
use App\Models\MessagePack;
use App\Models\MessageUsage;
use App\Services\PlanLimitService;

beforeEach(function () {
    $this->limits = app(PlanLimitService::class);
    $this->business = business();
    $this->business->plan->update(['max_staff' => 2, 'max_messages_per_month' => 2, 'extra_staff_price' => 5, 'monthly_price' => 19]);
    $this->business->refresh();
    $this->pack = MessagePack::create(['name' => 'Pequeño', 'messages' => 100, 'price' => 2.50, 'valid_days' => 90]);
});

it('los profesionales extra amplían el límite y suman $5 al mes cada uno', function () {
    staffMember($this->business);
    staffMember($this->business);
    expect($this->limits->canAddStaff($this->business->fresh()))->toBeFalse();

    $this->business->update(['extra_staff' => 1]);
    $b = $this->business->fresh();

    expect($this->limits->staffLimit($b))->toBe(3)
        ->and($this->limits->canAddStaff($b))->toBeTrue()
        ->and($this->limits->monthlyTotal($b))->toBe(24.0);
});

it('usa primero el cupo del plan y después el paquete extra', function () {
    $credit = $this->limits->addCredit($this->business, $this->pack);

    expect($this->limits->reserveMessage($this->business))->toBe('plan')
        ->and($this->limits->reserveMessage($this->business))->toBe('plan')
        ->and($this->limits->reserveMessage($this->business))->toBe('credito:'.$credit->id)
        ->and($credit->fresh()->remaining)->toBe(99)
        ->and($this->limits->creditBalance($this->business))->toBe(99);
});

it('sin cupo ni paquetes bloquea el envío', function () {
    $this->limits->reserveMessage($this->business);
    $this->limits->reserveMessage($this->business);

    expect($this->limits->reserveMessage($this->business))->toBeNull();
});

it('un paquete vencido no se usa', function () {
    $credit = $this->limits->addCredit($this->business, $this->pack);
    $this->travel(91)->days();
    MessageUsage::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'period' => now('America/El_Salvador')->format('Y-m'), 'sent' => 2]);

    expect($this->limits->reserveMessage($this->business))->toBeNull()
        ->and($credit->fresh()->remaining)->toBe(100);
});

it('un mensaje fallido se devuelve al paquete de donde salió', function () {
    $credit = $this->limits->addCredit($this->business, $this->pack);
    $this->limits->reserveMessage($this->business);
    $this->limits->reserveMessage($this->business);
    $charged = $this->limits->reserveMessage($this->business);

    $this->limits->releaseMessage($this->business, $charged);

    expect($credit->fresh()->remaining)->toBe(100)
        ->and($this->limits->messagesUsed($this->business))->toBe(2);
});

it('vender un paquete queda en la bitácora', function () {
    $this->limits->addCredit($this->business, $this->pack, 'BAC-77');

    expect(MessageCredit::withoutGlobalScopes()->sole()->reference)->toBe('BAC-77')
        ->and(AuditLog::where('action', 'mensajes.paquete_vendido')->count())->toBe(1);
});
