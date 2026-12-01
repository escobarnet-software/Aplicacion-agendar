<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Business;
use App\Models\Order;
use Carbon\CarbonImmutable;

/**
 * Horas para recoger pedidos: dentro del horario de pedidos del negocio,
 * con tiempo de preparación mínimo y un cupo de pedidos por cada 15 minutos
 * (para que la cocina no se sature).
 */
class OrderService
{
    public const STEP_MINUTES = 15;

    /** @return array<int, array{time: string, start: CarbonImmutable, left: int}> */
    public function pickupSlots(Business $business, string $date, bool $enforceRules = true): array
    {
        $tz = $business->timezone;
        $day = CarbonImmutable::parse($date, $tz)->startOfDay();

        if (! in_array($day->dayOfWeek, array_map('intval', (array) $business->setting('orders_days', [0, 1, 2, 3, 4, 5, 6])), true)) {
            return [];
        }

        $open = $day->setTimeFromTimeString($business->setting('orders_open', '10:00'));
        $close = $day->setTimeFromTimeString($business->setting('orders_close', '20:00'));
        $earliest = $enforceRules ? now()->addMinutes((int) $business->setting('orders_prep_minutes', 30)) : now()->subMinutes(30);
        $capacity = max(1, (int) $business->setting('orders_per_slot', 5));

        $taken = Order::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->whereIn('status', [OrderStatus::Received->value, OrderStatus::Confirmed->value, OrderStatus::Ready->value])
            ->whereBetween('pickup_at', [$open, $close])
            ->get(['pickup_at'])
            ->countBy(fn (Order $o) => $o->pickup_at->getTimestamp());

        $slots = [];
        for ($t = $open; $t->lessThanOrEqualTo($close); $t = $t->addMinutes(self::STEP_MINUTES)) {
            if ($t->lessThan($earliest)) {
                continue;
            }

            $left = $capacity - ($taken[$t->getTimestamp()] ?? 0);
            if ($left > 0) {
                $slots[] = ['time' => $t->format('H:i'), 'start' => $t, 'left' => $left];
            }
        }

        return $slots;
    }

    /** @return array<string, int> fecha => horas disponibles (próximos 7 días) */
    public function pickupDays(Business $business, int $days = 7): array
    {
        $result = [];
        $today = now($business->timezone)->toImmutable()->startOfDay();

        for ($i = 0; $i < $days; $i++) {
            $d = $today->addDays($i)->toDateString();
            $n = count($this->pickupSlots($business, $d));
            if ($n > 0) {
                $result[$d] = $n;
            }
        }

        return $result;
    }

    public function slotIsOpen(Business $business, CarbonImmutable $pickup, bool $enforceRules = true): bool
    {
        $local = $pickup->setTimezone($business->timezone);

        return collect($this->pickupSlots($business, $local->toDateString(), $enforceRules))
            ->contains(fn ($s) => $s['time'] === $local->format('H:i'));
    }
}
