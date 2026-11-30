<?php

namespace App\Billing;

use App\Models\Business;
use App\Models\Plan;

/** Pagos por transferencia o efectivo que registra Escobar Net desde el panel de administración. */
class ManualGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'manual';
    }

    public function supportsOnlineCheckout(): bool
    {
        return false;
    }

    public function checkoutUrl(Business $business, Plan $plan, int $months = 1): ?string
    {
        return null;
    }

    public function parseWebhook(array $payload, array $headers): ?array
    {
        return null;
    }
}
