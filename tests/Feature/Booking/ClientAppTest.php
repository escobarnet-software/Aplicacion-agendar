<?php

use App\Actions\BookAppointment;
use App\Actions\CancelAppointment;
use App\Actions\ConfirmAppointment;
use App\Enums\AppointmentSource;
use App\Jobs\SendReceiptEmail;
use App\Livewire\Client\BusinessDirectory;
use App\Livewire\Client\ClientAuth;
use App\Livewire\Client\ClientCompleteName;
use App\Livewire\Client\ClientProfile;
use App\Livewire\Client\ClientVerify;
use App\Mail\ReceiptMail;
use App\Models\Appointment;
use App\Models\ClientAccount;
use App\Models\Customer;
use App\Services\ClientVerification;
use App\Support\FullName;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->business = business(['name' => 'Barbería del Centro', 'slug' => 'barberia-centro', 'municipality' => 'Soyapango']);
    $this->staff = staffMember($this->business);
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $this->client = ClientAccount::create(['name' => 'Ana Rivas', 'email' => 'ana@correo.test', 'phone' => '+50370001234', 'password' => 'password123'])->markVerified();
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

it('el cliente entra con su correo (sin importar mayúsculas o espacios)', function () {
    Livewire::test(ClientAuth::class)->set('identifier', '  ANA@correo.test ')->set('password', 'password123')->call('login')
        ->assertHasNoErrors()->assertRedirect(route('client.home'));
    expect(Auth::guard('client')->id())->toBe($this->client->id);
});

it('con teléfono, clave equivocada o correo inexistente no entra y no dice si la cuenta existe', function () {
    Livewire::test(ClientAuth::class)->set('identifier', '7000-1234')->set('password', 'password123')->call('login')
        ->assertHasErrors(['identifier']);
    Livewire::test(ClientAuth::class)->set('identifier', 'ana@correo.test')->set('password', 'otra-clave1')->call('login')
        ->assertHasErrors(['identifier']);
    Livewire::test(ClientAuth::class)->set('identifier', 'nadie@correo.test')->set('password', 'otra-clave1')->call('login')
        ->assertHasErrors(['identifier']);

    expect(Auth::guard('client')->check())->toBeFalse();
});

it('bloquea la cuenta 5 minutos tras 5 claves equivocadas', function () {
    foreach (range(1, 5) as $i) {
        Livewire::test(ClientAuth::class)->set('identifier', 'ana@correo.test')->set('password', 'mala-clave'.$i)->call('login');
    }

    Livewire::test(ClientAuth::class)->set('identifier', 'ana@correo.test')->set('password', 'password123')->call('login')
        ->assertHasErrors(['identifier']);
    expect(Auth::guard('client')->check())->toBeFalse();
});

it('registro sin DUI: nombre completo, correo obligatorio, un teléfono por cuenta y código al teléfono', function () {
    config(['saas.show_codes' => true]);

    $form = fn () => Livewire::test(ClientAuth::class)->set('mode', 'register')
        ->set('name', 'Pedro Pérez Gómez')->set('phone', '7555-1234')->set('email', 'pedro@correo.test')
        ->set('password', 'clave1234')->set('password_confirmation', 'clave1234');

    $form()->set('email', '')->call('register')->assertHasErrors(['email' => 'required']);
    $form()->set('name', 'Pedrito')->call('register')->assertHasErrors(['name']);
    $form()->set('phone', '7000-1234')->call('register')->assertHasErrors(['phone']);

    $form()->set('name', 'pedro   PÉREZ gómez')->call('register')->assertHasNoErrors()->assertRedirect(route('client.verify'));

    $pedro = ClientAccount::where('email', 'pedro@correo.test')->first();
    expect($pedro->name)->toBe('Pedro Pérez Gómez')
        ->and($pedro->dui)->toBeNull()
        ->and($pedro->isVerified())->toBeFalse()
        ->and(session('demo_codes'))->toHaveKey('telefono')->not->toHaveKey('correo');

    $this->get('/mi/citas')->assertRedirect('/mi/verificar');
    $this->get('/mi/verificar')->assertOk()->assertSee('Le enviamos un código de 6 números a su teléfono');

    Livewire::test(ClientVerify::class)->set('phoneCode', '000000')->call('verifyCodes')->assertHasErrors(['phoneCode']);
    Livewire::test(ClientVerify::class)->set('phoneCode', session('demo_codes.telefono'))
        ->call('verifyCodes')->assertHasNoErrors()->assertRedirect(route('client.home'));

    expect($pedro->fresh()->isVerified())->toBeTrue();
    $this->get('/mi/citas')->assertOk();
});

it('exige nombre completo: «Juanjo» o «Cliente» no sirven', function () {
    foreach (['Juanjo', 'Mari', 'Cliente Uno', 'J. Pérez', 'Ana123 Rivas', ''] as $bad) {
        expect(FullName::isValid($bad))->toBeFalse($bad);
    }
    foreach (['Juan José Pérez López', 'María de los Ángeles Rivas', 'Ana Rivas'] as $ok) {
        expect(FullName::isValid($ok))->toBeTrue($ok);
    }
});

it('las cuentas antiguas con apodo deben completar su nombre para seguir', function () {
    $this->client->forceFill(['name' => 'Juanjo'])->save();
    $this->actingAs($this->client, 'client');

    $this->get('/mi/citas')->assertRedirect('/mi/completar-nombre');

    Livewire::test(ClientCompleteName::class)->set('name', 'Juanjo')->call('save')->assertHasErrors(['name']);
    Livewire::test(ClientCompleteName::class)->set('name', 'Juan José Martínez Rivas')->call('save')->assertHasNoErrors();

    expect($this->client->fresh()->name)->toBe('Juan José Martínez Rivas');
    $this->get('/mi/citas')->assertOk();
});

it('registro sin DUI y entrada con correo en las pantallas', function () {
    $this->get('/mi/registro')->assertOk()->assertDontSee('DUI')->assertSee('data-mask="phone"', false)->assertSee('Nombre completo');
    $this->get('/mi/entrar')->assertOk()->assertSee('Correo electrónico')->assertDontSee('DUI');
});

it('los códigos vencen, tienen límite de intentos y de reenvíos', function () {
    Mail::fake();
    $c = ClientAccount::create(['name' => 'Luz Mena', 'email' => 'luz@correo.test', 'phone' => '+50376543210', 'password' => 'clave1234']);
    $svc = app(ClientVerification::class);

    $codes = $svc->send($c);
    expect($codes)->toHaveKey('telefono')->not->toHaveKey('correo')
        ->and($svc->send($c))->toBeString(); // reenviar en menos de 60 s: espere

    foreach (range(1, 5) as $i) {
        $svc->verify($c, null, '999999');
    }
    expect($svc->verify($c, null, $codes['telefono'])['telefono'])->toContain('Demasiados intentos');

    $this->travel(61)->seconds();
    $codes = $svc->send($c);
    $this->travel(16)->minutes();
    expect($svc->verify($c, null, $codes['telefono']))->toHaveKey('telefono')
        ->and($c->fresh()->isVerified())->toBeFalse();
});

it('envía comprobantes por correo: solicitud, confirmación y cancelación', function () {
    Mail::fake();
    Queue::fake();
    $b = business();
    $s = staffMember($b);
    $svc = service($b, 30, 0, [$s]);
    $cust = Customer::withoutGlobalScopes()->create(['business_id' => $b->id, 'client_account_id' => $this->client->id, 'name' => 'Ana Rivas', 'phone' => '+50370001234']);
    $a = app(BookAppointment::class)->handle($b, $svc, $s, sv('2026-12-08 09:00'), [], AppointmentSource::PublicPage, customer: $cust);

    Queue::assertPushed(SendReceiptEmail::class, fn ($j) => $j->event === 'solicitada');

    (new SendReceiptEmail('cita', $a->id, 'solicitada'))->handle();
    Mail::assertSent(ReceiptMail::class, fn ($m) => $m->hasTo('ana@correo.test') && str_contains($m->subjectLine, 'Recibimos su solicitud'));

    app(ConfirmAppointment::class)->handle($a);
    app(CancelAppointment::class)->handle($a, 'panel', 'Cierre por lluvia');
    Queue::assertPushed(SendReceiptEmail::class, fn ($j) => $j->event === 'confirmada');
    Queue::assertPushed(SendReceiptEmail::class, fn ($j) => $j->event === 'cancelada');

    (new SendReceiptEmail('cita', $a->id, 'cancelada'))->handle();
    Mail::assertSent(ReceiptMail::class, fn ($m) => str_contains($m->intro, 'Cierre por lluvia'));
    expect((new ReceiptMail('x', 'y', 'z', [['Negocio', 'X']], 'https://ejemplo.test', 'X'))->render())->toContain('Guarde este correo como comprobante');
});
