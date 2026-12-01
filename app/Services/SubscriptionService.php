<?php

namespace App\Services;

use App\Enums\SubscriptionState;
use App\Models\Business;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function state(Business $business): SubscriptionState
    {
        if ($business->suspended_at !== null) {
            return SubscriptionState::Suspended;
        }

        $now = now();

        if ($business->current_period_ends_at?->isFuture()) {
            return SubscriptionState::Active;
        }

        if ($business->current_period_ends_at === null && $business->trial_ends_at?->isFuture()) {
            return SubscriptionState::Trial;
        }

        $endedAt = $this->accessEndsAt($business);

        if ($endedAt !== null && $now->lessThan($endedAt->copy()->addDays(config('saas.grace_days')))) {
            return SubscriptionState::Grace;
        }

        return SubscriptionState::ReadOnly;
    }

    /** Fecha en que termina (o terminó) el acceso pagado o de prueba. */
    public function accessEndsAt(Business $business): ?CarbonInterface
    {
        return $business->current_period_ends_at ?? $business->trial_ends_at;
    }

    /** Fecha en que el negocio pasa (o pasó) a solo lectura. */
    public function readOnlyAt(Business $business): ?CarbonInterface
    {
        return $this->accessEndsAt($business)?->copy()->addDays(config('saas.grace_days'));
    }

    public function daysLeft(Business $business): int
    {
        $state = $this->state($business);
        $target = $state === SubscriptionState::Grace ? $this->readOnlyAt($business) : $this->accessEndsAt($business);

        if (! $target) {
            return 0;
        }

        // Días de calendario en hora del negocio: vence "en 3 días" aunque falten 3 días y 18 horas.
        $tz = $business->timezone;

        return max(0, (int) now($tz)->startOfDay()->diffInDays($target->copy()->setTimezone($tz)->startOfDay(), false));
    }

    public function startTrial(Business $business): void
    {
        $business->forceFill([
            'trial_ends_at' => now()->addDays(config('saas.trial_days'))->endOfDay(),
            'plan_id' => $business->plan_id
                ?? Plan::where('is_active', true)->forMode($business->mode())->orderBy('sort_order')->value('id')
                ?? Plan::where('is_active', true)->orderBy('sort_order')->value('id'),
        ])->save();
    }

    /**
     * Registra un pago manual y extiende el período pagado.
     * Si el negocio está al día, el nuevo período comienza al terminar el actual.
     */
    public function recordPayment(
        Business $business,
        Plan $plan,
        float $amount,
        string $method,
        int $months = 1,
        ?string $reference = null,
        ?string $notes = null,
        ?User $recordedBy = null,
    ): SubscriptionPayment {
        return DB::transaction(function () use ($business, $plan, $amount, $method, $months, $reference, $notes, $recordedBy) {
            $start = $business->current_period_ends_at?->isFuture()
                ? Carbon::parse($business->current_period_ends_at)->addSecond()->startOfDay()
                : now()->startOfDay();

            $end = $start->copy()->addMonthsNoOverflow($months)->subDay()->endOfDay();

            $payment = SubscriptionPayment::withoutGlobalScopes()->create([
                'business_id' => $business->id,
                'plan_id' => $plan->id,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'notes' => $notes,
                'recorded_by' => $recordedBy?->id,
            ]);

            $business->forceFill([
                'plan_id' => $plan->id,
                'current_period_ends_at' => $end,
            ])->save();

            app(AuditLogger::class)->log('pago.registrado', $payment, [
                'monto' => $amount,
                'metodo' => $method,
                'meses' => $months,
                'hasta' => $end->toDateString(),
            ], $business);

            return $payment;
        });
    }

    public function suspend(Business $business, ?string $reason = null): void
    {
        $business->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason])->save();
        app(AuditLogger::class)->log('negocio.suspendido', $business, ['motivo' => $reason], $business);
    }

    public function reactivate(Business $business): void
    {
        $business->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
        app(AuditLogger::class)->log('negocio.reactivado', $business, [], $business);
    }
}
