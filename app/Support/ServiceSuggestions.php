<?php

namespace App\Support;

use App\Enums\BusinessType;

/** Servicios sugeridos por rubro para arrancar rápido (el dueño los ajusta). */
class ServiceSuggestions
{
    public static function for(?BusinessType $type): array
    {
        return match ($type) {
            BusinessType::Dental => [
                ['name' => 'Consulta y diagnóstico', 'duration_minutes' => 30, 'price' => 25],
                ['name' => 'Limpieza dental', 'duration_minutes' => 45, 'price' => 35],
                ['name' => 'Resina (calza)', 'duration_minutes' => 60, 'price' => 45],
                ['name' => 'Extracción simple', 'duration_minutes' => 45, 'price' => 40],
            ],
            BusinessType::Barbershop => [
                ['name' => 'Corte de cabello', 'duration_minutes' => 30, 'price' => 7],
                ['name' => 'Corte + barba', 'duration_minutes' => 45, 'price' => 10],
                ['name' => 'Arreglo de barba', 'duration_minutes' => 20, 'price' => 5],
            ],
            BusinessType::Salon => [
                ['name' => 'Corte de dama', 'duration_minutes' => 45, 'price' => 12],
                ['name' => 'Tinte completo', 'duration_minutes' => 120, 'price' => 35],
                ['name' => 'Manicure', 'duration_minutes' => 45, 'price' => 10],
            ],
            BusinessType::Aesthetics => [
                ['name' => 'Limpieza facial profunda', 'duration_minutes' => 60, 'price' => 30],
                ['name' => 'Depilación con cera', 'duration_minutes' => 30, 'price' => 15],
                ['name' => 'Masaje relajante', 'duration_minutes' => 60, 'price' => 35],
            ],
            BusinessType::Physio => [
                ['name' => 'Evaluación inicial', 'duration_minutes' => 45, 'price' => 20],
                ['name' => 'Sesión de fisioterapia', 'duration_minutes' => 60, 'price' => 25],
            ],
            BusinessType::Psychology => [
                ['name' => 'Primera consulta', 'duration_minutes' => 60, 'price' => 40],
                ['name' => 'Sesión de terapia', 'duration_minutes' => 50, 'price' => 35],
            ],
            BusinessType::Vet => [
                ['name' => 'Consulta general', 'duration_minutes' => 30, 'price' => 15],
                ['name' => 'Vacunación', 'duration_minutes' => 20, 'price' => 12],
                ['name' => 'Baño y corte', 'duration_minutes' => 90, 'price' => 20],
            ],
            default => [
                ['name' => 'Consulta', 'duration_minutes' => 30, 'price' => 20],
            ],
        };
    }
}
