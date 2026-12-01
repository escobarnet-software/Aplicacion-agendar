<?php

namespace Database\Seeders;

use App\Models\MessagePack;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // max_staff = lo que se reserva: profesionales, mesas, espacios o habitaciones.
        $plans = [
            // ---- Citas (clínicas, barberías, salones, talleres…) ----
            ['slug' => 'basico', 'name' => 'Básico', 'description' => 'Para quien atiende solo o con un asistente.', 'monthly_price' => 19, 'max_staff' => 2, 'max_messages_per_month' => 300,
                'features' => ['Página de reservas 24/7', 'Recordatorios por WhatsApp', 'Agenda en el celular'], 'modes' => ['citas'], 'allows_deposits' => false, 'allows_orders' => false, 'is_featured' => false, 'sort_order' => 1],
            ['slug' => 'pro', 'name' => 'Pro', 'description' => 'Para negocios con un equipo pequeño.', 'monthly_price' => 35, 'max_staff' => 5, 'max_messages_per_month' => 600,
                'features' => ['Todo lo del Básico', 'Recordatorio 2 horas antes', 'Reportes de ingresos e inasistencias', 'Cobro de anticipo con su propio enlace'], 'modes' => ['citas'], 'allows_deposits' => true, 'allows_orders' => false, 'is_featured' => true, 'sort_order' => 2],
            ['slug' => 'clinica', 'name' => 'Clínica', 'description' => 'Para clínicas con varios consultorios.', 'monthly_price' => 59, 'max_staff' => 15, 'max_messages_per_month' => 1000,
                'features' => ['Todo lo del Pro', 'Importación de pacientes', 'Soporte prioritario por WhatsApp'], 'modes' => ['citas'], 'allows_deposits' => true, 'allows_orders' => false, 'is_featured' => false, 'sort_order' => 3],
            // ---- Restaurantes ----
            ['slug' => 'restaurante', 'name' => 'Restaurante', 'description' => 'Reservas de mesa y pedidos para llevar.', 'monthly_price' => 29, 'max_staff' => 25, 'max_messages_per_month' => 600,
                'features' => ['Reservas por número de personas', 'Pedidos para recoger con menú', 'Avisos por WhatsApp'], 'modes' => ['mesas'], 'allows_deposits' => false, 'allows_orders' => true, 'is_featured' => true, 'sort_order' => 10],
            ['slug' => 'restaurante-plus', 'name' => 'Restaurante Plus', 'description' => 'Para restaurantes grandes o con eventos.', 'monthly_price' => 49, 'max_staff' => 80, 'max_messages_per_month' => 1500,
                'features' => ['Todo lo de Restaurante', 'Anticipo para grupos y fechas especiales', 'Reportes de demanda'], 'modes' => ['mesas'], 'allows_deposits' => true, 'allows_orders' => true, 'is_featured' => false, 'sort_order' => 11],
            // ---- Pedidos ----
            ['slug' => 'pedidos', 'name' => 'Pedidos', 'description' => 'Comida para llevar, panaderías y pastelerías.', 'monthly_price' => 19, 'max_staff' => 1, 'max_messages_per_month' => 800,
                'features' => ['Menú en línea con carrito', 'Horas para recoger con cupo', 'Aviso «su pedido está listo»'], 'modes' => ['pedidos'], 'allows_deposits' => true, 'allows_orders' => true, 'is_featured' => true, 'sort_order' => 20],
            // ---- Espacios ----
            ['slug' => 'espacios', 'name' => 'Espacios', 'description' => 'Canchas, salones, estudios y salas.', 'monthly_price' => 25, 'max_staff' => 6, 'max_messages_per_month' => 500,
                'features' => ['Alquiler por horas sin choques', 'Cobro de anticipo con su propio enlace'], 'modes' => ['espacios'], 'allows_deposits' => true, 'allows_orders' => false, 'is_featured' => true, 'sort_order' => 30],
            // ---- Hospedaje ----
            ['slug' => 'hospedaje', 'name' => 'Hospedaje', 'description' => 'Hostales, cabañas y casas de playa.', 'monthly_price' => 39, 'max_staff' => 15, 'max_messages_per_month' => 500,
                'features' => ['Reservas por fechas de entrada y salida', 'Cobro de anticipo con su propio enlace'], 'modes' => ['hospedaje'], 'allows_deposits' => true, 'allows_orders' => false, 'is_featured' => true, 'sort_order' => 40],
            ['slug' => 'hotel', 'name' => 'Hotel', 'description' => 'Hoteles con muchas habitaciones.', 'monthly_price' => 79, 'max_staff' => 60, 'max_messages_per_month' => 1500,
                'features' => ['Todo lo de Hospedaje', 'Soporte prioritario'], 'modes' => ['hospedaje'], 'allows_deposits' => true, 'allows_orders' => false, 'is_featured' => false, 'sort_order' => 41],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan + ['is_active' => true, 'extra_staff_price' => 5]);
        }

        $packs = [
            ['name' => 'Pequeño', 'messages' => 100, 'price' => 2.50, 'sort_order' => 1],
            ['name' => 'Mediano', 'messages' => 300, 'price' => 6.50, 'sort_order' => 2],
            ['name' => 'Grande', 'messages' => 600, 'price' => 12.00, 'sort_order' => 3],
            ['name' => 'Clínica', 'messages' => 1000, 'price' => 19.00, 'sort_order' => 4],
        ];

        foreach ($packs as $pack) {
            MessagePack::updateOrCreate(['name' => $pack['name']], $pack + ['valid_days' => 90, 'is_active' => true]);
        }
    }
}
