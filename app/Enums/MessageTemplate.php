<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MessageTemplate: string implements HasLabel
{
    case BookingRequest = 'solicitud_recibida';
    case BookingConfirmation = 'confirmacion_reserva';
    case Reminder24h = 'recordatorio_24h';
    case Reminder2h = 'recordatorio_2h';
    case OrderReceived = 'pedido_recibido';
    case OrderConfirmed = 'pedido_confirmado';
    case OrderReady = 'pedido_listo';
    case Reply = 'respuesta';
    case Inbound = 'entrante';

    public function getLabel(): string
    {
        return match ($this) {
            self::BookingRequest => 'Solicitud recibida',
            self::BookingConfirmation => 'Cita confirmada por el negocio',
            self::Reminder24h => 'Recordatorio 24 h',
            self::Reminder2h => 'Recordatorio 2 h',
            self::OrderReceived => 'Pedido recibido',
            self::OrderConfirmed => 'Pedido confirmado',
            self::OrderReady => 'Pedido listo',
            self::Reply => 'Respuesta automática',
            self::Inbound => 'Respuesta del cliente',
        };
    }

    /** Nombre de la plantilla aprobada en Meta. */
    public function metaName(): string
    {
        return config("whatsapp.templates.{$this->value}", $this->value);
    }
}
