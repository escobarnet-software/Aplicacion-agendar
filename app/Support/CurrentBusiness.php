<?php

namespace App\Support;

use App\Models\Business;

/**
 * Negocio (tenant) activo en la petición actual.
 *
 * Lo fija el panel de Filament al resolver el tenant, la página pública al
 * resolver el slug y los jobs cuando trabajan para un negocio concreto.
 */
class CurrentBusiness
{
    protected ?Business $business = null;

    public function set(?Business $business): void
    {
        $this->business = $business;
    }

    public function get(): ?Business
    {
        return $this->business;
    }

    public function id(): ?int
    {
        return $this->business?->getKey();
    }

    public function forget(): void
    {
        $this->business = null;
    }

    /**
     * Ejecuta el callback con un negocio activo y restaura el anterior.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAs(Business $business, callable $callback): mixed
    {
        $previous = $this->business;
        $this->business = $business;

        try {
            return $callback();
        } finally {
            $this->business = $previous;
        }
    }
}
