<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\EnsureClientIsVerified;
use App\Livewire\Booking\BookingPage;
use App\Livewire\Booking\ManageAppointment;
use App\Livewire\Booking\ManageOrder;
use App\Livewire\Booking\OrderPage;
use App\Livewire\Booking\StayBooking;
use App\Livewire\Client\BusinessDirectory;
use App\Livewire\Client\ClientAuth;
use App\Livewire\Client\ClientCompleteName;
use App\Livewire\Client\ClientHome;
use App\Livewire\Client\ClientProfile;
use App\Livewire\Client\ClientVerify;
use App\Livewire\Client\MyAppointments;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

// Sitio comercial
Route::get('/', fn () => view('marketing.home', [
    'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
]))->name('home');
Route::view('/terminos', 'legal.terms')->name('legal.terms');

// Guía «Empiece aquí» y acceso de un toque a las cuentas de prueba (solo con SAAS_DEMO=true)
Route::get('/demo', [DemoController::class, 'show'])->name('demo');
Route::post('/demo/entrar/{role}', [DemoController::class, 'login'])->middleware('throttle:30,1')->name('demo.login');
Route::view('/privacidad', 'legal.privacy')->name('legal.privacy');

// Página pública de reservas de cada negocio
Route::get('/r/{slug}', BookingPage::class)->name('booking.show');
Route::get('/r/{slug}/hospedaje', StayBooking::class)->name('booking.stay');
Route::get('/r/{slug}/pedido', OrderPage::class)->name('booking.order');
Route::get('/p/{token}', ManageOrder::class)->name('order.manage');

// El cliente gestiona su cita con el token que recibió por WhatsApp
Route::get('/c/{token}', ManageAppointment::class)
    ->middleware('throttle:manage-appointment')
    ->name('appointment.manage');

// App de clientes (/mi): se instala en el teléfono como aplicación
Route::prefix('mi')->group(function () {
    Route::middleware('throttle:manage-appointment')->group(function () {
        Route::get('/entrar', ClientAuth::class)->name('client.login');
        Route::get('/registro', ClientAuth::class)->name('client.register');
    });

    Route::get('/manifest.webmanifest', [PwaController::class, 'clientApp'])->name('pwa.manifest.client');

    Route::middleware('auth:client')->get('/verificar', ClientVerify::class)->name('client.verify');
    Route::middleware('auth:client')->get('/completar-nombre', ClientCompleteName::class)->name('client.complete-name');

    Route::middleware(['auth:client', EnsureClientIsVerified::class])->group(function () {
        Route::get('/', ClientHome::class)->name('client.home');
        Route::get('/buscar', BusinessDirectory::class)->name('client.search');
        Route::get('/citas', MyAppointments::class)->name('client.appointments');
        Route::get('/perfil', ClientProfile::class)->name('client.profile');
    });
});
Route::redirect('/cuenta', '/mi');
Route::redirect('/cuenta/entrar', '/mi/entrar');
Route::redirect('/cuenta/registro', '/mi/registro');

// PWA
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/r/{slug}/manifest.webmanifest', [PwaController::class, 'business'])->name('pwa.manifest.business');
Route::view('/offline', 'pwa.offline')->name('pwa.offline');

// Webhook de WhatsApp Cloud API (sin CSRF: lo llama Meta)
Route::middleware('throttle:whatsapp-webhook')->group(function () {
    Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
    Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])->name('webhooks.whatsapp');
});
