<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'basico',
                'name' => 'Básico',
                'description' => 'Para quien atiende solo o con un asistente.',
                'monthly_price' => 19,
                'max_staff' => 2,
                'max_messages_per_month' => 300,
                'features' => ['Página de reservas 24/7', 'Recordatorios con Confirmar / Cancelar', 'Agenda en el celular'],
                'is_featured' => false,
                'sort_order' => 1,
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro',
                'description' => 'Para negocios con un equipo pequeño.',
                'monthly_price' => 35,
                'max_staff' => 5,
                'max_messages_per_month' => 1000,
                'features' => ['Todo lo del Básico', 'Recordatorio 2 horas antes', 'Reportes de ingresos e inasistencias', 'Usuarios para recepción'],
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'clinica',
                'name' => 'Clínica',
                'description' => 'Para clínicas con varios consultorios.',
                'monthly_price' => 59,
                'max_staff' => 15,
                'max_messages_per_month' => 3000,
                'features' => ['Todo lo del Pro', 'Importación de pacientes', 'Soporte prioritario por WhatsApp'],
                'is_featured' => false,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan + ['is_active' => true]);
        }
    }
}
