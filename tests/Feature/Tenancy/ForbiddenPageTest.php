<?php

use App\Enums\UserRole;
use App\Models\User;

it('muestra una página en español para cambiar de cuenta cuando el rol no tiene acceso', function () {
    $owner = user(business());

    $this->actingAs($owner)->get('/admin')
        ->assertForbidden()
        ->assertSee('Esta área no es para su cuenta')
        ->assertSee($owner->email)
        ->assertSee('Cerrar sesión y entrar con otra cuenta');
});

it('desde esa página se puede cerrar sesión', function () {
    $admin = User::create(['name' => 'A', 'email' => 'a@a.test', 'password' => 'password123', 'role' => UserRole::SuperAdmin, 'email_verified_at' => now()]);

    $this->actingAs($admin)->get('/app')->assertForbidden()->assertSee('Volver a mi panel');
    $this->post('/admin/logout')->assertRedirect();
    $this->assertGuest();
});
