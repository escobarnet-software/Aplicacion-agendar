<?php

use App\Livewire\Client\BusinessDirectory;
use App\Livewire\Client\ClientProfile;
use App\Models\Appointment;
use App\Models\ClientAccount;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->business = business(['name' => 'Barbería del Centro', 'slug' => 'barberia-centro', 'municipality' => 'Soyapango']);
    $this->staff = staffMember($this->business);
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $this->client = ClientAccount::create(['name' => 'Ana Rivas', 'email' => 'ana@correo.test', 'phone' => '+50370001234', 'dui' => '01234567-8', 'password' => 'password123']);
});

it('sin sesión la app manda a entrar', function () {
    $this->get('/mi')->assertRedirect('/mi/entrar');
    $this->get('/mi/entrar')->assertOk()->assertSee('Bienvenido');
    $this->get('/cuenta')->assertRedirect('/mi');
});

it('el inicio muestra la próxima cita del cliente', function () {
    $c = Customer::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'client_account_id' => $this->client->id, 'name' => 'Ana Rivas', 'phone' => '+50370001234']);
    Appointment::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'customer_id' => $c->id, 'staff_id' => $this->staff->id, 'service_id' => $this->service->id, 'starts_at' => sv('2026-12-08 09:00'), 'ends_at' => sv('2026-12-08 09:30')]);

    Auth::guard('client')->login($this->client);
    $this->get('/mi')->assertOk()->assertSee('Hola, Ana')->assertSee('Barbería del Centro')->assertSee('9:00 a. m.');
});

it('busca negocios por nombre, municipio y tipo', function () {
    business(['name' => 'Clínica Dental Norte', 'onboarded_at' => now()]); // sin servicios: no aparece
    Auth::guard('client')->login($this->client);

    Livewire::test(BusinessDirectory::class)->assertSee('Barbería del Centro')
        ->set('search', 'soyapango')->assertSee('Barbería del Centro')
        ->set('search', 'santa ana')->assertDontSee('Barbería del Centro')
        ->set('search', '')->set('type', 'barberia')->assertDontSee('Barbería del Centro'); // el negocio de prueba es dental
});

it('el cliente actualiza su perfil y su contraseña', function () {
    Auth::guard('client')->login($this->client);

    Livewire::test(ClientProfile::class)
        ->set('name', 'Ana Gabriela Rivas')->set('phone', '7111-2222')->call('save')->assertHasNoErrors()
        ->set('current_password', 'password123')->set('password', 'nueva1234')->set('password_confirmation', 'nueva1234')->call('changePassword')->assertHasNoErrors();

    $fresh = $this->client->fresh();
    expect($fresh->name)->toBe('Ana Gabriela Rivas')->and($fresh->phone)->toBe('+50371112222')
        ->and(Hash::check('nueva1234', $fresh->password))->toBeTrue();
});

it('sirve el manifest de la app de clientes', function () {
    $this->getJson('/mi/manifest.webmanifest')->assertOk()->assertJsonPath('start_url', '/mi')->assertJsonPath('display', 'standalone');
});
