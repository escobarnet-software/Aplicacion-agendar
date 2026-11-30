<?php

namespace App\Billing;

use App\Models\Business;
use App\Models\Plan;

/**
 * Pasarela de pago. En la V1 los pagos se registran a mano (ManualGateway).
 * Para cobrar en línea (por ejemplo Wompi El Salvador) basta con implementar
 * esta interfaz y cambiar el binding en AppServiceProvider: el webhook de la
 * pasarela llamará a SubscriptionService::recordPayment() al confirmar el cobro.
 */
interface PaymentGateway
{
    public function name(): string;

    /** ¿Puede el negocio pagar en línea desde el panel? */
    public function supportsOnlineCheckout(): bool;

    /** URL donde el dueño paga el plan elegido (null si el pago es manual). */
    public function checkoutUrl(Business $business, Plan $plan, int $months = 1): ?string;

    /**
     * Valida y procesa la notificación de la pasarela.
     *
     * @return array{business_id: int, plan_id: int, amount: float, months: int, reference: string}|null
     */
    public function parseWebhook(array $payload, array $headers): ?array;
}
