<?php

use App\Enums\UserRole;
use App\Filament\Admin\Resources\Businesses\Pages\CreateBusiness;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\ClientAccount;
use App\Models\Customer;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@prueba.test', 'password' => 'password123', 'role' => UserRole::SuperAdmin, 'email_verified_at' => now()]);
    $this->business = business(['name' => 'Barbería Central']);
    user($this->business);
    $staff = staffMember($this->business);
    $service = service($this->business, 30, 0, [$staff]);
    $account = ClientAccount::create(['name' => 'Ana', 'email' => 'ana@correo.test', 'phone' => '+50370001111', 'dui' => '01234567-8', 'password' => 'password123']);
    $c = Customer::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'client_account_id' => $account->id, 'name' => 'Ana', 'phone' => '+50370001111']);
    Appointment::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'customer_id' => $c->id, 'staff_id' => $staff->id, 'service_id' => $service->id, 'starts_at' => sv('2026-12-08 09:00'), 'ends_at' => sv('2026-12-08 09:30')]);
});

it('el admin abre todas sus secciones', function (string $path) {
    $this->actingAs($this->admin)->get($path)->assertOk();
})->with([
    '/admin', '/admin/negocios', '/admin/negocios/nuevo', '/admin/usuarios', '/admin/cuentas-clientes',
    '/admin/citas', '/admin/clientes-finales', '/admin/mensajes', '/admin/whatsapp', '/admin/pagos',
    '/admin/planes', '/admin/paquetes-mensajes', '/admin/bitacora',
]);

it('el admin abre y edita la ficha de un negocio', function () {
    $this->actingAs($this->admin);
    $this->get('/admin/negocios/'.$this->business->id)->assertOk()->assertSee('Barbería Central');
    $this->get('/admin/negocios/'.$this->business->id.'/editar')->assertOk();
});

it('el admin crea un negocio con su dueño', function () {
    $this->actingAs($this->admin);
    Filament::setCurrentPanel('admin');

    Livewire::test(CreateBusiness::class)
        ->fillForm([
            'name' => 'Salón Bella', 'slug' => 'salon-bella', 'type' => 'salon_belleza', 'phone' => '7000-8888',
            'owner_name' => 'Rosa', 'owner_email' => 'rosa@salon.test', 'owner_password' => 'clave12345',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $b = Business::where('slug', 'salon-bella')->sole();
    expect($b->owner->email)->toBe('rosa@salon.test')->and($b->trial_ends_at)->not->toBeNull();
});

it('un dueño no puede entrar a las secciones globales del admin', function () {
    $this->actingAs(user($this->business))->get('/admin/cuentas-clientes')->assertForbidden();
});
