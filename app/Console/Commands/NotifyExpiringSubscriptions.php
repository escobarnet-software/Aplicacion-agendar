<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionState;
use App\Models\Business;
use App\Notifications\SubscriptionExpiring;
use App\Services\SubscriptionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('suscripciones:avisar')]
#[Description('Avisa a los dueños cuya prueba o plan vence pronto, o que están en período de gracia')]
class NotifyExpiringSubscriptions extends Command
{
    public function handle(SubscriptionService $subscriptions): int
    {
        $sent = 0;

        Business::with('owner')->whereNull('suspended_at')->chunkById(100, function ($businesses) use ($subscriptions, &$sent) {
            foreach ($businesses as $business) {
                $state = $subscriptions->state($business);
                $days = $subscriptions->daysLeft($business);

                $notify = match ($state) {
                    SubscriptionState::Trial, SubscriptionState::Active => in_array($days, [3, 1], true),
                    SubscriptionState::Grace => true,
                    default => false,
                };

                if ($notify && $business->owner) {
                    $business->owner->notify(new SubscriptionExpiring($business, $state, $days));
                    $sent++;
                }
            }
        });

        $this->info("Avisos enviados: {$sent}");

        return self::SUCCESS;
    }
}
