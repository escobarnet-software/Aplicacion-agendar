<?php

use App\Http\Controllers\PwaController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Livewire\Booking\BookingPage;
use App\Livewire\Booking\ManageAppointment;
use App\Livewire\Client\ClientAuth;
use App\Livewire\Client\MyAppointments;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

// Sitio comercial
Route::get('/', fn () => view('marketing.home', [
    'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
]))->name('home');
Route::view('/terminos', 'legal.terms')->name('legal.terms');
Route::view('/privacidad', 'legal.privacy')->name('legal.privacy');

// Página pública de reservas de cada negocio
Route::get('/r/{slug}', BookingPage::class)->name('booking.show');

// El cliente gestiona su cita con el token que recibió por WhatsApp
Route::get('/c/{token}', ManageAppointment::class)
    ->middleware('throttle:manage-appointment')
    ->name('appointment.manage');

// Cuenta del cliente final
Route::middleware('throttle:manage-appointment')->group(function () {
    Route::get('/cuenta/entrar', ClientAuth::class)->name('client.login');
    Route::get('/cuenta/registro', ClientAuth::class)->name('client.register');
});
Route::get('/cuenta', MyAppointments::class)->middleware('auth:client')->name('client.appointments');

// PWA
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/r/{slug}/manifest.webmanifest', [PwaController::class, 'business'])->name('pwa.manifest.business');
Route::view('/offline', 'pwa.offline')->name('pwa.offline');

// Webhook de WhatsApp Cloud API (sin CSRF: lo llama Meta)
Route::middleware('throttle:whatsapp-webhook')->group(function () {
    Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
    Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])->name('webhooks.whatsapp');
});
