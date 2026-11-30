<?php

namespace App\Services;

use App\Models\Business;
use App\Models\MessageCredit;
use App\Models\MessagePack;
use App\Models\MessageUsage;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\MessageLimitWarning;
use Illuminate\Support\Facades\DB;

/**
 * Límites del plan: profesionales (plan + extras comprados) y mensajes
 * (cupo mensual del plan, luego paquetes extra que aún no vencen).
 */
class PlanLimitService
{
    public const CHARGED_PLAN = 'plan';

    public function period(?Business $business = null): string
    {
        return now($business?->timezone ?? config('app.timezone'))->format('Y-m');
    }

    public function messageLimit(Business $business): int
    {
        return (int) ($business->plan?->max_messages_per_month ?? 0);
    }

    /** Profesionales activos permitidos: los del plan más los extra contratados. */
    public function staffLimit(Business $business): int
    {
        return (int) ($business->plan?->max_staff ?? 1) + (int) $business->extra_staff;
    }

    public function extraStaffPrice(Business $business): float
    {
        return (float) ($business->plan?->extra_staff_price ?? 5);
    }

    /** Lo que el negocio paga al mes: plan + profesionales extra. */
    public function monthlyTotal(Business $business): float
    {
        return (float) ($business->plan?->monthly_price ?? 0) + $business->extra_staff * $this->extraStaffPrice($business);
    }

    public function messagesUsed(Business $business): int
    {
        return (int) MessageUsage::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('period', $this->period($business))
            ->value('sent');
    }

    /** Mensajes extra comprados que todavía se pueden usar. */
    public function creditBalance(Business $business): int
    {
        return (int) MessageCredit::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->usable()
            ->sum('remaining');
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
     * Reserva un mensaje de forma atómica: primero del cupo del plan, después del
     * paquete extra que vence antes. Devuelve de dónde salió ("plan" o "credito:{id}")
     * o null si ya no queda nada.
     */
    public function reserveMessage(Business $business): ?string
    {
        $limit = $this->messageLimit($business);
        $period = $this->period($business);
        $threshold = (float) config('saas.message_warning_threshold', 0.8);
        $notify = null;

        $charged = DB::transaction(function () use ($business, $limit, $period, $threshold, &$notify) {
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

            if ($usage->sent < $limit) {
                $usage->sent++;

                if ($usage->warned_80_at === null && $limit > 0 && $usage->sent >= (int) ceil($limit * $threshold)) {
                    $usage->warned_80_at = now();
                    $notify = 80;
                }

                $usage->save();

                return self::CHARGED_PLAN;
            }

            $credit = MessageCredit::withoutGlobalScopes()
                ->where('business_id', $business->id)
                ->usable()
                ->orderBy('expires_at')
                ->lockForUpdate()
                ->first();

            if ($credit) {
                $credit->decrement('remaining');

                return 'credito:'.$credit->id;
            }

            if ($usage->warned_100_at === null) {
                $usage->warned_100_at = now();
                $usage->save();
                $notify = 100;
            }

            return null;
        });

        if ($notify !== null) {
            $business->owner?->notify(new MessageLimitWarning($business, $notify, $this->messagesUsed($business), $limit));
        }

        return $charged;
    }

    /** Devuelve un mensaje a donde se cobró (cuando el envío falló definitivamente). */
    public function releaseMessage(Business $business, ?string $chargedTo = self::CHARGED_PLAN): void
    {
        if ($chargedTo !== null && str_starts_with($chargedTo, 'credito:')) {
            MessageCredit::withoutGlobalScopes()
                ->whereKey((int) substr($chargedTo, 8))
                ->where('business_id', $business->id)
                ->increment('remaining');

            return;
        }

        MessageUsage::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('period', $this->period($business))
            ->where('sent', '>', 0)
            ->decrement('sent');
    }

    /** Registra la venta de un paquete de mensajes. */
    public function addCredit(Business $business, MessagePack $pack, ?string $reference = null, ?User $by = null): MessageCredit
    {
        $credit = MessageCredit::withoutGlobalScopes()->create([
            'business_id' => $business->id,
            'message_pack_id' => $pack->id,
            'messages' => $pack->messages,
            'remaining' => $pack->messages,
            'price' => $pack->price,
            'expires_at' => now()->addDays($pack->valid_days)->endOfDay(),
            'reference' => $reference,
            'recorded_by' => $by?->id,
        ]);

        app(AuditLogger::class)->log('mensajes.paquete_vendido', $credit, [
            'paquete' => $pack->name, 'mensajes' => $pack->messages, 'precio' => (float) $pack->price,
        ], $business);

        return $credit;
    }
}
