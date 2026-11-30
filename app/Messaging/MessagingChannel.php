<?php

namespace App\Messaging;

use App\Models\Business;

/**
 * Canal de mensajería. Para agregar SMS o correo basta con implementar
 * esta interfaz y registrarla en MessagingManager; el resto del sistema
 * (jobs, bitácora, límites) no cambia.
 */
interface MessagingChannel
{
    public function name(): string;

    /** ¿Este negocio tiene el canal listo para enviar? */
    public function isAvailableFor(Business $business): bool;

    public function sendTemplate(Business $business, OutgoingTemplate $message): SendResult;

    /** Texto libre (en WhatsApp solo dentro de la ventana de 24 h de atención). */
    public function sendText(Business $business, string $to, string $text): SendResult;

    /** Costo estimado en USD de un mensaje de plantilla. */
    public function estimatedCost(): float;
}
