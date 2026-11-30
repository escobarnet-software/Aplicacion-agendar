<?php

namespace App\Database;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\PostgresConnection;

/**
 * Laravel formatea las fechas de las consultas sin convertir la zona horaria.
 * Una fecha en hora de El Salvador (UTC−6) terminaría comparándose como si
 * fuera UTC. Aquí toda fecha se normaliza a UTC antes de enviarse a PostgreSQL.
 */
class UtcPostgresConnection extends PostgresConnection
{
    public function prepareBindings(array $bindings)
    {
        foreach ($bindings as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $bindings[$key] = CarbonImmutable::instance($value)->utc();
            }
        }

        return parent::prepareBindings($bindings);
    }
}
