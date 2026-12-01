<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PwaController extends Controller
{
    /** Manifest de la plataforma (panel del negocio). */
    public function manifest(): JsonResponse
    {
        return $this->json([
            'name' => config('saas.name').' — Agenda',
            'short_name' => config('saas.name'),
            'description' => 'Agenda de citas con recordatorios por WhatsApp.',
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#F8FAFC',
            'theme_color' => config('saas.brand_color'),
            'lang' => 'es-SV',
            'icons' => $this->icons(),
            'shortcuts' => [
                ['name' => 'Agenda', 'url' => '/app', 'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192']]],
            ],
        ]);
    }

    /** Manifest de la página de reservas de un negocio: se instala con su nombre y color. */
    public function business(string $slug): JsonResponse
    {
        $business = Business::where('slug', $slug)->firstOrFail();

        return $this->json([
            'name' => $business->name.' — Reservas',
            'short_name' => Str::limit($business->name, 12, ''),
            'description' => 'Reserve su cita en '.$business->name,
            'start_url' => route('booking.show', $business->slug, false),
            'scope' => '/r/'.$business->slug,
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#FFFFFF',
            'theme_color' => $business->brand_color,
            'lang' => 'es-SV',
            'icons' => $this->icons(),
        ]);
    }

    /** Manifest de la app de clientes: reservar y ver citas en cualquier negocio. */
    public function clientApp(): JsonResponse
    {
        return $this->json([
            'id' => '/mi',
            'name' => config('saas.name').' — Mis citas',
            'short_name' => config('saas.name'),
            'description' => 'Reserve y administre sus citas en clínicas, barberías y salones de El Salvador.',
            'start_url' => '/mi',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#F6F7F9',
            'theme_color' => '#FFFFFF',
            'lang' => 'es-SV',
            'categories' => ['lifestyle', 'health', 'productivity'],
            'icons' => $this->icons(),
            'shortcuts' => [
                ['name' => 'Reservar cita', 'url' => '/mi/buscar', 'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192']]],
                ['name' => 'Mis citas', 'url' => '/mi/citas', 'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192']]],
            ],
        ]);
    }

    protected function icons(): array
    {
        return [
            ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
            ['src' => asset('icons/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];
    }

    protected function json(array $data): JsonResponse
    {
        return response()->json($data, 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
