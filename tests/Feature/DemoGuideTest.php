<?php

use App\Enums\UserRole;
use App\Models\ClientAccount;
use App\Models\User;

beforeEach(function () {
    $this->business = business();
    User::create(['business_id' => $this->business->id, 'name' => 'Dueña', 'email' => 'duena@sonrisaplena.test', 'password' => 'password', 'role' => UserRole::Owner, 'email_verified_at' => now()]);
    User::create(['name' => 'Admin', 'email' => 'admin@escobarnet.test', 'password' => 'password', 'role' => UserRole::SuperAdmin, 'email_verified_at' => now()]);
    ClientAccount::create(['name' => 'Andrea', 'email' => 'cliente@correo.test', 'phone' => '+50371234567', 'dui' => '01234567-8', 'password' => 'password']);
});

it('muestra la guía con los botones solo en modo demo', function () {
    config(['saas.demo' => true]);
    $this->get('/demo')->assertOk()->assertSee('Recorrido recomendado')->assertSee('Entrar como cliente');

    config(['saas.demo' => false]);
    $this->get('/demo')->assertOk()->assertDontSee('Entrar como cliente (Andrea)');
});

it('entra con un toque a cada cuenta de prueba', function (string $role, string $guard, string $to) {
    config(['saas.demo' => true]);

    $this->post("/demo/entrar/{$role}")->assertRedirect($to);
    $this->assertAuthenticated($guard);
})->with([
    ['cliente', 'client', '/mi'],
    ['duena', 'web', '/app'],
    ['admin', 'web', '/admin'],
]);

it('el acceso rápido no existe fuera del modo demo', function () {
    config(['saas.demo' => false]);
    $this->post('/demo/entrar/admin')->assertNotFound();
    $this->assertGuest('web');
});
