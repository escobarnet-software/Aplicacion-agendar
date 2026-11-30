<?php

use App\Enums\UserRole;
use App\Filament\Shared\Pages\UnifiedLogin;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('el súper administrador puede entrar desde la pantalla del negocio y va a su panel', function () {
    User::create(['name' => 'A', 'email' => 'admin@prueba.test', 'password' => 'password123', 'role' => UserRole::SuperAdmin, 'email_verified_at' => now()]);
    Filament::setCurrentPanel('app');

    Livewire::test(UnifiedLogin::class)
        ->fillForm(['email' => 'admin@prueba.test', 'password' => 'password123'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(url('/admin'));

    $this->assertAuthenticated();
});

it('el dueño puede entrar desde la pantalla de administración y va a su negocio', function () {
    $owner = user(business(), UserRole::Owner, ['password' => 'password123']);
    Filament::setCurrentPanel('admin');

    Livewire::test(UnifiedLogin::class)
        ->fillForm(['email' => $owner->email, 'password' => 'password123'])
        ->call('authenticate')
        ->assertRedirect(url('/app'));
});

it('una clave incorrecta sigue siendo rechazada', function () {
    $owner = user(business(), UserRole::Owner, ['password' => 'password123']);
    Filament::setCurrentPanel('app');

    Livewire::test(UnifiedLogin::class)
        ->fillForm(['email' => $owner->email, 'password' => 'otra-clave'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});
