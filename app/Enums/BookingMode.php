<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Cómo reserva cada rubro. Todos usan el mismo motor (agenda sin choques),
 * pero cambian las palabras, los pasos y lo que se pide al cliente.
 *
 *  - citas:     servicio + profesional + hora (clínicas, barberías, talleres…)
 *  - mesas:     personas + hora; se asigna la mesa más pequeña que alcance (restaurantes)
 *  - espacios:  espacio + duración + hora (canchas, salones, estudios)
 *  - hospedaje: tipo de habitación + entrada + salida (hoteles, hostales, cabañas)
 *  - pedidos:   menú + carrito + hora para recoger (comida para llevar, panaderías)
 */
enum BookingMode: string implements HasDescription, HasLabel
{
    case Appointments = 'citas';
    case Tables = 'mesas';
    case Spaces = 'espacios';
    case Stays = 'hospedaje';
    case Orders = 'pedidos';

    public function getLabel(): string
    {
        return match ($this) {
            self::Appointments => 'Citas',
            self::Tables => 'Reservas de mesa',
            self::Spaces => 'Alquiler de espacios',
            self::Stays => 'Hospedaje',
            self::Orders => 'Pedidos para recoger',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Appointments => 'El cliente elige servicio, profesional y hora.',
            self::Tables => 'El cliente dice cuántas personas van y a qué hora; el sistema aparta la mesa adecuada.',
            self::Spaces => 'El cliente aparta una cancha, salón o estudio por horas.',
            self::Stays => 'El cliente elige habitación, fecha de entrada y de salida.',
            self::Orders => 'El cliente arma su pedido del menú y elige a qué hora pasa a recoger.',
        };
    }

    /** Lo que se reserva (Staff en la base de datos). */
    public function resourceLabel(bool $plural = false): string
    {
        return match ($this) {
            self::Appointments => $plural ? 'Profesionales' : 'Profesional',
            self::Tables => $plural ? 'Mesas' : 'Mesa',
            self::Spaces => $plural ? 'Espacios' : 'Espacio',
            self::Stays => $plural ? 'Habitaciones' : 'Habitación',
            self::Orders => $plural ? 'Puntos de entrega' : 'Punto de entrega',
        };
    }

    /** Lo que se ofrece (Service en la base de datos). */
    public function offeringLabel(bool $plural = false): string
    {
        return match ($this) {
            self::Appointments => $plural ? 'Servicios' : 'Servicio',
            self::Tables => $plural ? 'Tipos de reserva' : 'Tipo de reserva',
            self::Spaces => $plural ? 'Tarifas' : 'Tarifa',
            self::Stays => $plural ? 'Tipos de habitación' : 'Tipo de habitación',
            self::Orders => $plural ? 'Productos' : 'Producto',
        };
    }

    /** Cómo se llama una reserva hecha. */
    public function bookingLabel(bool $plural = false): string
    {
        return match ($this) {
            self::Appointments => $plural ? 'Citas' : 'Cita',
            self::Orders => $plural ? 'Pedidos' : 'Pedido',
            default => $plural ? 'Reservas' : 'Reserva',
        };
    }

    public function bookingNoun(): string
    {
        return mb_strtolower($this->bookingLabel());
    }

    public function icon(): string
    {
        return match ($this) {
            self::Appointments => 'heroicon-o-calendar-days',
            self::Tables => 'heroicon-o-users',
            self::Spaces => 'heroicon-o-square-3-stack-3d',
            self::Stays => 'heroicon-o-home-modern',
            self::Orders => 'heroicon-o-shopping-bag',
        };
    }

    /** ¿Usa capacidad (personas) en lo que se reserva? */
    public function usesCapacity(): bool
    {
        return in_array($this, [self::Tables, self::Spaces, self::Stays], true);
    }

    /** ¿Las reservas tienen personas? */
    public function asksPartySize(): bool
    {
        return in_array($this, [self::Tables, self::Stays], true);
    }
}
