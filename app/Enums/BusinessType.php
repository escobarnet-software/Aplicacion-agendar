<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Rubros. Cada uno define su modo de reserva y su categoría para el directorio.
 * Los valores existentes no cambian (ya hay negocios guardados con ellos).
 */
enum BusinessType: string implements HasLabel
{
    // Salud y bienestar
    case Dental = 'clinica_dental';
    case Medical = 'clinica_medica';
    case Aesthetics = 'clinica_estetica';
    case Physio = 'fisioterapia';
    case Psychology = 'psicologia';
    case Nutrition = 'nutricion';
    case Spa = 'spa';
    // Belleza
    case Barbershop = 'barberia';
    case Salon = 'salon_belleza';
    case Nails = 'unas';
    case Tattoo = 'tatuajes';
    // Mascotas
    case Vet = 'veterinaria';
    case Grooming = 'grooming';
    // Servicios profesionales y otros
    case Legal = 'abogados';
    case Accounting = 'contadores';
    case Mechanic = 'taller_mecanico';
    case CarWash = 'autolavado';
    case Tutoring = 'tutorias';
    case Photography = 'fotografia';
    case Trainer = 'entrenador';
    // Comida
    case Restaurant = 'restaurante';
    case Cafe = 'cafeteria';
    case Bar = 'bar';
    case TakeAway = 'comida_para_llevar';
    case Bakery = 'panaderia';
    // Espacios
    case SportsCourt = 'canchas';
    case EventHall = 'salon_eventos';
    case Coworking = 'coworking';
    case Studio = 'estudio';
    // Hospedaje
    case Hotel = 'hotel';
    case Hostel = 'hostal';
    case Cabins = 'cabanas';

    case Other = 'otro';

    public function getLabel(): string
    {
        return match ($this) {
            self::Dental => 'Clínica dental',
            self::Medical => 'Clínica médica',
            self::Aesthetics => 'Clínica de estética',
            self::Physio => 'Fisioterapia',
            self::Psychology => 'Psicología',
            self::Nutrition => 'Nutrición',
            self::Spa => 'Spa y masajes',
            self::Barbershop => 'Barbería',
            self::Salon => 'Salón de belleza',
            self::Nails => 'Uñas y pestañas',
            self::Tattoo => 'Tatuajes',
            self::Vet => 'Veterinaria',
            self::Grooming => 'Estética de mascotas',
            self::Legal => 'Abogados y notarios',
            self::Accounting => 'Contadores',
            self::Mechanic => 'Taller mecánico',
            self::CarWash => 'Autolavado',
            self::Tutoring => 'Tutorías y clases',
            self::Photography => 'Fotografía',
            self::Trainer => 'Entrenador personal',
            self::Restaurant => 'Restaurante',
            self::Cafe => 'Cafetería',
            self::Bar => 'Bar',
            self::TakeAway => 'Comida para llevar',
            self::Bakery => 'Panadería y pastelería',
            self::SportsCourt => 'Canchas deportivas',
            self::EventHall => 'Salón de eventos',
            self::Coworking => 'Coworking y salas de reunión',
            self::Studio => 'Estudio de grabación o fotos',
            self::Hotel => 'Hotel',
            self::Hostel => 'Hostal',
            self::Cabins => 'Cabañas y casas de playa',
            self::Other => 'Otro',
        };
    }

    public function mode(): BookingMode
    {
        return match ($this) {
            self::Restaurant, self::Cafe, self::Bar => BookingMode::Tables,
            self::TakeAway, self::Bakery => BookingMode::Orders,
            self::SportsCourt, self::EventHall, self::Coworking, self::Studio => BookingMode::Spaces,
            self::Hotel, self::Hostel, self::Cabins => BookingMode::Stays,
            default => BookingMode::Appointments,
        };
    }

    public function category(): string
    {
        return match ($this) {
            self::Dental, self::Medical, self::Aesthetics, self::Physio, self::Psychology, self::Nutrition, self::Spa => 'Salud y bienestar',
            self::Barbershop, self::Salon, self::Nails, self::Tattoo => 'Belleza',
            self::Vet, self::Grooming => 'Mascotas',
            self::Restaurant, self::Cafe, self::Bar, self::TakeAway, self::Bakery => 'Comida',
            self::SportsCourt, self::EventHall, self::Coworking, self::Studio => 'Espacios y deporte',
            self::Hotel, self::Hostel, self::Cabins => 'Hospedaje',
            default => 'Servicios profesionales',
        };
    }

    /** Restaurantes y cafeterías pueden recibir además pedidos para llevar. */
    public function suggestsOrders(): bool
    {
        return in_array($this, [self::Restaurant, self::Cafe, self::TakeAway, self::Bakery], true);
    }

    /** Opciones agrupadas por categoría para los selectores. */
    public static function groupedOptions(): array
    {
        $groups = [];
        foreach (self::cases() as $case) {
            $groups[$case->category()][$case->value] = $case->getLabel();
        }

        return $groups;
    }

    /** Cómo se le llama al cliente final según el rubro. */
    public function customerNoun(): string
    {
        return match ($this) {
            self::Dental, self::Medical, self::Aesthetics, self::Physio, self::Psychology, self::Nutrition => 'paciente',
            self::Vet, self::Grooming => 'dueño de mascota',
            self::Hotel, self::Hostel, self::Cabins => 'huésped',
            self::Restaurant, self::Cafe, self::Bar => 'comensal',
            default => 'cliente',
        };
    }
}
