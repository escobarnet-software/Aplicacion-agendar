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
            BusinessType::Medical => [
                ['name' => 'Consulta general', 'duration_minutes' => 30, 'price' => 25],
                ['name' => 'Control', 'duration_minutes' => 20, 'price' => 15],
            ],
            BusinessType::Nutrition => [
                ['name' => 'Primera consulta nutricional', 'duration_minutes' => 60, 'price' => 30],
                ['name' => 'Control mensual', 'duration_minutes' => 30, 'price' => 20],
            ],
            BusinessType::Spa => [
                ['name' => 'Masaje relajante', 'duration_minutes' => 60, 'price' => 35],
                ['name' => 'Masaje descontracturante', 'duration_minutes' => 60, 'price' => 40],
                ['name' => 'Facial hidratante', 'duration_minutes' => 45, 'price' => 30],
            ],
            BusinessType::Nails => [
                ['name' => 'Manicure semipermanente', 'duration_minutes' => 60, 'price' => 15],
                ['name' => 'Uñas acrílicas', 'duration_minutes' => 120, 'price' => 30],
                ['name' => 'Extensión de pestañas', 'duration_minutes' => 90, 'price' => 35],
            ],
            BusinessType::Tattoo => [
                ['name' => 'Cotización y diseño', 'duration_minutes' => 30, 'price' => 0],
                ['name' => 'Sesión de tatuaje (2 h)', 'duration_minutes' => 120, 'price' => 80],
            ],
            BusinessType::Grooming => [
                ['name' => 'Baño perro pequeño', 'duration_minutes' => 60, 'price' => 12],
                ['name' => 'Baño y corte perro grande', 'duration_minutes' => 120, 'price' => 25],
            ],
            BusinessType::Legal => [
                ['name' => 'Consulta legal', 'duration_minutes' => 60, 'price' => 40],
                ['name' => 'Autenticación de documentos', 'duration_minutes' => 30, 'price' => 25],
            ],
            BusinessType::Accounting => [
                ['name' => 'Asesoría contable', 'duration_minutes' => 60, 'price' => 30],
                ['name' => 'Declaración de renta', 'duration_minutes' => 60, 'price' => 35],
            ],
            BusinessType::Mechanic => [
                ['name' => 'Diagnóstico', 'duration_minutes' => 60, 'price' => 20],
                ['name' => 'Cambio de aceite', 'duration_minutes' => 45, 'price' => 35],
                ['name' => 'Revisión de frenos', 'duration_minutes' => 90, 'price' => 30],
            ],
            BusinessType::CarWash => [
                ['name' => 'Lavado sencillo', 'duration_minutes' => 30, 'price' => 6],
                ['name' => 'Lavado completo + aspirado', 'duration_minutes' => 60, 'price' => 12],
                ['name' => 'Pulido y encerado', 'duration_minutes' => 120, 'price' => 35],
            ],
            BusinessType::Tutoring => [
                ['name' => 'Clase individual (1 h)', 'duration_minutes' => 60, 'price' => 12],
                ['name' => 'Refuerzo para examen (2 h)', 'duration_minutes' => 120, 'price' => 20],
            ],
            BusinessType::Photography => [
                ['name' => 'Sesión de fotos en estudio', 'duration_minutes' => 60, 'price' => 45],
                ['name' => 'Fotos para documentos', 'duration_minutes' => 15, 'price' => 5],
            ],
            BusinessType::Trainer => [
                ['name' => 'Entrenamiento personal', 'duration_minutes' => 60, 'price' => 15],
                ['name' => 'Evaluación física', 'duration_minutes' => 45, 'price' => 10],
            ],
            default => [
                ['name' => 'Consulta', 'duration_minutes' => 30, 'price' => 20],
            ],
        };
    }

    /** Restaurantes: grupos de mesas por cantidad de sillas. */
    public static function tables(): array
    {
        return [
            ['seats' => 2, 'quantity' => 4],
            ['seats' => 4, 'quantity' => 6],
            ['seats' => 6, 'quantity' => 2],
        ];
    }

    /** Canchas, salones y estudios. */
    public static function spaces(?BusinessType $type): array
    {
        return match ($type) {
            BusinessType::SportsCourt => [['name' => 'Cancha 1', 'capacity' => 10], ['name' => 'Cancha 2', 'capacity' => 10]],
            BusinessType::EventHall => [['name' => 'Salón principal', 'capacity' => 120], ['name' => 'Terraza', 'capacity' => 50]],
            BusinessType::Coworking => [['name' => 'Sala de reuniones', 'capacity' => 8], ['name' => 'Escritorio privado', 'capacity' => 1]],
            default => [['name' => 'Estudio A', 'capacity' => 6]],
        };
    }

    public static function rates(?BusinessType $type): array
    {
        return match ($type) {
            BusinessType::SportsCourt => [['name' => '1 hora', 'duration_minutes' => 60, 'price' => 25], ['name' => '2 horas', 'duration_minutes' => 120, 'price' => 45]],
            BusinessType::EventHall => [['name' => 'Medio día (4 h)', 'duration_minutes' => 240, 'price' => 250], ['name' => 'Día completo (8 h)', 'duration_minutes' => 480, 'price' => 450]],
            BusinessType::Coworking => [['name' => '1 hora', 'duration_minutes' => 60, 'price' => 8], ['name' => 'Medio día (4 h)', 'duration_minutes' => 240, 'price' => 25]],
            default => [['name' => '1 hora', 'duration_minutes' => 60, 'price' => 20], ['name' => '3 horas', 'duration_minutes' => 180, 'price' => 50]],
        };
    }

    /** Hospedaje: tipos de habitación con cantidad. */
    public static function roomTypes(?BusinessType $type): array
    {
        return match ($type) {
            BusinessType::Hostel => [['name' => 'Habitación privada', 'price' => 30, 'guests' => 2, 'quantity' => 4], ['name' => 'Cama en dormitorio compartido', 'price' => 12, 'guests' => 1, 'quantity' => 8]],
            BusinessType::Cabins => [['name' => 'Cabaña para 4', 'price' => 90, 'guests' => 4, 'quantity' => 2], ['name' => 'Casa de playa para 10', 'price' => 220, 'guests' => 10, 'quantity' => 1]],
            default => [['name' => 'Habitación doble', 'price' => 60, 'guests' => 2, 'quantity' => 6], ['name' => 'Habitación familiar', 'price' => 95, 'guests' => 4, 'quantity' => 2]],
        };
    }

    /** Menú de ejemplo para pedidos. */
    public static function products(?BusinessType $type): array
    {
        return match ($type) {
            BusinessType::Bakery => [
                ['name' => 'Pastel de tres leches (entero)', 'category' => 'Pasteles', 'price' => 18],
                ['name' => 'Quesadilla salvadoreña', 'category' => 'Pan dulce', 'price' => 1.25],
                ['name' => 'Semita', 'category' => 'Pan dulce', 'price' => 1],
            ],
            BusinessType::Restaurant, BusinessType::Cafe, BusinessType::Bar => [
                ['name' => 'Plato del día', 'category' => 'Platos fuertes', 'price' => 6.5],
                ['name' => 'Refresco natural', 'category' => 'Bebidas', 'price' => 1.5],
            ],
            default => [
                ['name' => 'Pupusa revuelta', 'category' => 'Pupusas', 'price' => 0.75],
                ['name' => 'Pupusa de queso con loroco', 'category' => 'Pupusas', 'price' => 0.85],
                ['name' => 'Horchata', 'category' => 'Bebidas', 'price' => 1.25],
            ],
        };
    }
}
