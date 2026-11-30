<?php

namespace App\Services;

use App\Enums\MessageStatus;
use App\Enums\SubscriptionState;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\MessageLog;
use Illuminate\Support\Collection;

/** Métricas globales para el súper administrador. */
class PlatformMetrics
{
    /** @return array<string, int> estado => cantidad */
    public function businessesByState(): array
    {
        $counts = array_fill_keys(array_map(fn ($s) => $s->value, SubscriptionState::cases()), 0);

        Business::query()->get()->each(function (Business $b) use (&$counts) {
            $counts[$b->subscriptionState()->value]++;
        });

        return $counts;
    }

    /** Ingreso mensual recurrente: precio del plan de cada negocio con suscripción pagada vigente. */
    public function mrr(): float
    {
        return (float) Business::with('plan')->get()
            ->filter(fn (Business $b) => $b->subscriptionState() === SubscriptionState::Active)
            ->sum(fn (Business $b) => (float) $b->plan?->monthly_price);
    }

    /** @return array{count: int, cost: float} */
    public function messagesThisMonth(): array
    {
        $q = MessageLog::withoutGlobalScopes()
            ->where('direction', 'out')
            ->whereIn('status', MessageStatus::billableValues())
            ->where('created_at', '>=', now('America/El_Salvador')->startOfMonth());

        return ['count' => (clone $q)->count(), 'cost' => round((float) (clone $q)->sum('estimated_cost'), 2)];
    }

    /** Negocios con acceso vigente que no crearon citas en los últimos días. */
    public function atRisk(?int $days = null): Collection
    {
        $days ??= (int) config('saas.at_risk_days', 7);
        $since = now()->subDays($days);

        $active = Appointment::withoutGlobalScopes()->where('created_at', '>=', $since)->distinct()->pluck('business_id');

        return Business::with(['plan', 'owner'])
            ->whereNotIn('id', $active)
            ->whereNull('suspended_at')
            ->get()
            ->filter(fn (Business $b) => $b->isWritable())
            ->values();
    }
}
