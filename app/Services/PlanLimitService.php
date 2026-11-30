<?php

namespace App\Services;

use App\Models\Business;
use App\Models\MessageUsage;
use App\Models\Staff;
use App\Notifications\MessageLimitWarning;
use Illuminate\Support\Facades\DB;

class PlanLimitService
{
    public function period(?Business $business = null): string
    {
        return now($business?->timezone ?? config('app.timezone'))->format('Y-m');
    }

    public function messageLimit(Business $business): int
    {
        return (int) ($business->plan?->max_messages_per_month ?? 0);
    }

    public function staffLimit(Business $business): int
    {
        return (int) ($business->plan?->max_staff ?? 1);
    }

    public function messagesUsed(Business $business): int
    {
        return (int) MessageUsage::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('period', $this->period($business))
            ->value('sent');
    }

    public function activeStaffCount(Business $business): int
    {
        return Staff::withoutGlobalScopes()->where('business_id', $business->id)->where('is_active', true)->count();
    }

    public function canAddStaff(Business $business): bool
    {
        return $this->activeStaffCount($business) < $this->staffLimit($business);
    }

    /**
     * Reserva un mensaje del cupo mensual de forma atómica.
     * Devuelve false si el negocio ya llegó al límite de su plan.
     */
    public function reserveMessage(Business $business): bool
    {
        $limit = $this->messageLimit($business);
        $period = $this->period($business);
        $threshold = (float) config('saas.message_warning_threshold', 0.8);
        $notify = null;

        $reserved = DB::transaction(function () use ($business, $limit, $period, $threshold, &$notify) {
            MessageUsage::withoutGlobalScopes()->insertOrIgnore([
                'business_id' => $business->id,
                'period' => $period,
                'sent' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $usage = MessageUsage::withoutGlobalScopes()
                ->where('business_id', $business->id)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if ($usage->sent >= $limit) {
                if ($usage->warned_100_at === null) {
                    $usage->warned_100_at = now();
                    $usage->save();
                    $notify = 100;
                }

                return false;
            }

            $usage->sent++;

            if ($usage->warned_80_at === null && $limit > 0 && $usage->sent >= (int) ceil($limit * $threshold)) {
                $usage->warned_80_at = now();
                $notify = 80;
            }

            $usage->save();

            return true;
        });

        if ($notify !== null) {
            $business->owner?->notify(new MessageLimitWarning($business, $notify, $this->messagesUsed($business), $limit));
        }

        return $reserved;
    }

    /** Devuelve un mensaje al cupo (cuando el envío falló definitivamente). */
    public function releaseMessage(Business $business): void
    {
        MessageUsage::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('period', $this->period($business))
            ->where('sent', '>', 0)
            ->decrement('sent');
    }
}
