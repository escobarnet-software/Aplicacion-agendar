<?php

use App\Actions\BookAppointment;
use App\Actions\CancelAppointment;
use App\Actions\ConfirmAppointment;
use App\Enums\AppointmentSource;
use App\Jobs\SendReceiptEmail;
use App\Livewire\Client\BusinessDirectory;
use App\Livewire\Client\ClientAuth;
use App\Livewire\Client\ClientProfile;
use App\Livewire\Client\ClientVerify;
use App\Mail\ReceiptMail;
use App\Models\Appointment;
use App\Models\ClientAccount;
use App\Models\Customer;
use App\Services\ClientVerification;
use App\Support\Dui;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->business = business(['name' => 'Barbería del Centro', 'slug' => 'barberia-centro', 'municipality' => 'Soyapango']);
    $this->staff = staffMember($this->business);
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $this->client = ClientAccount::create(['name' => 'Ana Rivas', 'email' => 'ana@correo.test', 'phone' => '+50370001234', 'dui' => '01234567-8', 'password' => 'password123'])->markVerified();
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

it('el cliente entra con su teléfono o con su DUI, sin correo', function () {
    Livewire::test(ClientAuth::class)->set('identifier', '7000-1234')->set('password', 'password123')->call('login')
        ->assertHasNoErrors()->assertRedirect(route('client.home'));
    expect(Auth::guard('client')->id())->toBe($this->client->id);

    Auth::guard('client')->logout();
    Livewire::test(ClientAuth::class)->set('identifier', '01234567-8')->set('password', 'password123')->call('login')
        ->assertHasNoErrors();
    expect(Auth::guard('client')->id())->toBe($this->client->id);
});

it('con correo o clave equivocada no entra y no dice si la cuenta existe', function () {
    Livewire::test(ClientAuth::class)->set('identifier', 'ana@correo.test')->set('password', 'password123')->call('login')
        ->assertHasErrors(['identifier']);
    Livewire::test(ClientAuth::class)->set('identifier', '7000-1234')->set('password', 'otra-clave1')->call('login')
        ->assertHasErrors(['identifier']);
    Livewire::test(ClientAuth::class)->set('identifier', '7999-9999')->set('password', 'otra-clave1')->call('login')
        ->assertHasErrors(['identifier']);

    expect(Auth::guard('client')->check())->toBeFalse();
});

it('bloquea la cuenta 5 minutos tras 5 claves equivocadas', function () {
    foreach (range(1, 5) as $i) {
        Livewire::test(ClientAuth::class)->set('identifier', '7000-1234')->set('password', 'mala-clave'.$i)->call('login');
    }

    Livewire::test(ClientAuth::class)->set('identifier', '7000-1234')->set('password', 'password123')->call('login')
        ->assertHasErrors(['identifier']);
    expect(Auth::guard('client')->check())->toBeFalse();
});

it('el correo es obligatorio y no se permiten dos cuentas con el mismo teléfono', function () {
    config(['saas.show_codes' => true]);
    Mail::fake();

    Livewire::test(ClientAuth::class)->set('mode', 'register')
        ->set('name', 'Pedro Pérez Gómez')->set('dui', '00000001-8')->set('phone', '7555-1234')
        ->set('password', 'clave1234')->set('password_confirmation', 'clave1234')
        ->call('register')->assertHasErrors(['email' => 'required']);

    Livewire::test(ClientAuth::class)->set('mode', 'register')
        ->set('name', 'Pedro Pérez Gómez')->set('dui', '00000001-8')->set('phone', '7000-1234')
        ->set('password', 'clave1234')->set('password_confirmation', 'clave1234')
        ->call('register')->assertHasErrors(['phone']);

    Livewire::test(ClientAuth::class)->set('mode', 'register')
        ->set('name', 'Pedro Pérez Gómez')->set('dui', '00000001-8')->set('phone', '7555-1234')->set('email', 'pedro@correo.test')
        ->set('password', 'clave1234')->set('password_confirmation', 'clave1234')
        ->call('register')->assertHasNoErrors()->assertRedirect(route('client.verify'));

    $pedro = ClientAccount::where('phone', '+50375551234')->first();
    expect($pedro->email)->toBe('pedro@correo.test')->and($pedro->isVerified())->toBeFalse();

    // Sin confirmar, la app lo manda a poner los códigos.
    $this->get('/mi/citas')->assertRedirect('/mi/verificar');
    $this->get('/mi/verificar')->assertOk()->assertSee('Confirme que es usted');

    // Código equivocado: avisa cuántos intentos quedan.
    Livewire::test(ClientVerify::class)->set('emailCode', '000000')->set('phoneCode', session('demo_codes.telefono'))
        ->call('verifyCodes')->assertHasErrors(['emailCode']);
    expect($pedro->fresh()->phone_verified_at)->not->toBeNull()->and($pedro->fresh()->email_verified_at)->toBeNull();

    Livewire::test(ClientVerify::class)->set('emailCode', session('demo_codes.correo'))
        ->call('verifyCodes')->assertHasNoErrors()->assertRedirect(route('client.home'));
    expect($pedro->fresh()->isVerified())->toBeTrue();
    $this->get('/mi/citas')->assertOk();
});

it('en la demostración acepta cualquier DUI de 9 dígitos; en producción revisa el verificador', function () {
    config(['saas.demo' => true]);
    expect(Dui::isValid('12345678-9'))->toBeTrue()
        ->and(Dui::normalize('123456789'))->toBe('12345678-9')
        ->and(Dui::isValid('1234567'))->toBeFalse();

    config(['saas.demo' => false]);
    expect(Dui::isValid('12345678-9'))->toBeFalse();
});

it('las páginas de registro traen el formato automático del DUI y del teléfono', function () {
    $this->get('/mi/registro')->assertOk()->assertSee('data-mask="dui"', false)->assertSee('data-mask="phone"', false);
    $this->get('/mi/entrar')->assertOk()->assertSee('data-mask="dui-or-phone"', false);
});

it('los códigos vencen, tienen límite de intentos y de reenvíos', function () {
    Mail::fake();
    $c = ClientAccount::create(['name' => 'Luz Mena', 'email' => 'luz@correo.test', 'phone' => '+50376543210', 'dui' => '00000001-8', 'password' => 'clave1234']);
    $svc = app(ClientVerification::class);

    $codes = $svc->send($c);
    expect($codes)->toHaveKeys(['correo', 'telefono'])
        ->and($svc->send($c))->toBeString(); // reenviar en menos de 60 s: espere

    foreach (range(1, 5) as $i) {
        $svc->verify($c, '999999', null);
    }
    expect($svc->verify($c, $codes['correo'], null)['correo'])->toContain('Demasiados intentos');

    $this->travel(61)->seconds();
    $codes = $svc->send($c);
    $this->travel(16)->minutes();
    expect($svc->verify($c, $codes['correo'], $codes['telefono']))->toHaveKey('correo')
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
