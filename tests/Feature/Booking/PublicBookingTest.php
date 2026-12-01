<?php

use App\Actions\BookAppointment;
use App\Actions\ConfirmAppointment;
use App\Actions\MarkAppointmentOutcome;
use App\Enums\AppointmentStatus;
use App\Enums\MessageTemplate;
use App\Jobs\SendAppointmentMessage;
use App\Livewire\Booking\BookingPage;
use App\Livewire\Booking\ManageAppointment;
use App\Mail\VerificationCodeMail;
use App\Models\Appointment;
use App\Models\ClientAccount;
use App\Models\Customer;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->business = business(['slug' => 'clinica-prueba']);
    $this->staff = staffMember($this->business);
    $this->service = service($this->business, 30, 0, [$this->staff]);
});

function clientAccount(array $attrs = []): ClientAccount
{
    return ClientAccount::create(array_merge([
        'name' => 'Ana Gabriela Rivas', 'email' => uniqid().'@correo.test', 'phone' => '+50370001234', 'dui' => '01234567-8', 'password' => 'password123',
    ], $attrs))->markVerified();
}

function bookThrough($test, array $data = [])
{
    if (! Auth::guard('client')->check()) {
        Auth::guard('client')->login(clientAccount(isset($data['phone']) && Phone::isValid($data['phone']) ? ['phone' => Phone::normalize($data['phone'])] : []));
    }

    $component = Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->call('selectService', $test->service->id)   // un solo profesional: salta a la hora
        ->assertSet('step', 'time')
        ->call('selectDate', '2026-12-08')
        ->call('selectSlot', '09:00')
        ->assertSet('step', 'details')
        ->set('website', $data['website'] ?? '');

    $test->travel(5)->seconds();

    return $component->call('book');
}

it('muestra la página pública del negocio', function () {
    $this->get('/r/clinica-prueba')->assertOk()->assertSee($this->business->name)->assertSee($this->service->name);
});

it('responde 404 con un slug que no existe', function () {
    $this->get('/r/no-existe')->assertNotFound();
});

it('reserva de punta a punta desde la página pública', function () {
    bookThrough($this)->assertSet('step', 'done')->assertHasNoErrors();

    $appointment = Appointment::withoutGlobalScopes()->sole();
    expect($appointment->source->value)->toBe('pagina_publica')
        ->and($appointment->localStart()->format('Y-m-d H:i'))->toBe('2026-12-08 09:00')
        ->and($appointment->customer->phone)->toBe('+50370001234');
});

it('sin cuenta con DUI no se puede reservar', function () {
    Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->call('selectService', $this->service->id)
        ->call('selectDate', '2026-12-08')
        ->call('selectSlot', '09:00')
        ->tap(fn () => $this->travel(5)->seconds())
        ->call('book')
        ->assertHasErrors('form');

    expect(Appointment::withoutGlobalScopes()->count())->toBe(0);
});

it('el cliente crea su cuenta con DUI dentro del flujo, confirma sus dos códigos y reserva', function () {
    config(['saas.show_codes' => true]);
    Mail::fake();

    $page = Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->call('selectService', $this->service->id)
        ->call('selectDate', '2026-12-08')
        ->call('selectSlot', '09:00')
        ->set('name', 'Carlos López')->set('dui', '012345678')->set('phone', '7111-2222')
        ->set('email', 'carlos@correo.test')->set('password', 'clave1234')->set('password_confirmation', 'clave1234')
        ->call('registerClient')
        ->assertHasNoErrors()
        ->assertSee('Confirme que es usted');

    Mail::assertSent(VerificationCodeMail::class, fn ($m) => $m->hasTo('carlos@correo.test') && $m->code === session('demo_codes.correo'));

    // Sin códigos no puede reservar.
    $this->travel(5)->seconds();
    $page->call('book')->assertHasErrors('form');

    $page->set('emailCode', session('demo_codes.correo'))->set('phoneCode', session('demo_codes.telefono'))
        ->call('verifyCodes')->assertHasNoErrors()
        ->call('book')
        ->assertSet('step', 'done');

    $customer = Appointment::withoutGlobalScopes()->sole()->customer;
    expect($customer->phone)->toBe('+50371112222')
        ->and($customer->clientAccount->dui)->toBe('01234567-8');
});

it('rechaza un DUI con dígito verificador inválido o repetido', function () {
    clientAccount(['email' => 'otro@correo.test']);

    Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->set('name', 'X Y Z')->set('dui', '12345678-9')->set('phone', '7111-2222')->set('email', 'a@a.test')
        ->set('password', 'clave1234')->set('password_confirmation', 'clave1234')
        ->call('registerClient')->assertHasErrors('dui');

    Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->set('name', 'X Y Z')->set('dui', '01234567-8')->set('phone', '7111-2222')->set('email', 'b@b.test')
        ->set('password', 'clave1234')->set('password_confirmation', 'clave1234')
        ->call('registerClient')->assertHasErrors('dui_normalized');
});

it('limita las citas activas por cliente en un negocio', function () {
    $this->business->update(['settings' => ['min_notice_minutes' => 0, 'slot_interval' => 30, 'max_active_per_client' => 1]]);

    bookThrough($this)->assertSet('step', 'done');

    Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->call('selectService', $this->service->id)->call('selectDate', '2026-12-09')->call('selectSlot', '09:00')
        ->tap(fn () => $this->travel(5)->seconds())
        ->call('book')
        ->assertHasErrors('form');
});

it('el cliente ve sus citas en su portal', function () {
    bookThrough($this);
    $this->actingAs(Auth::guard('client')->user(), 'client');

    $this->get('/mi/citas')->assertOk()->assertSee($this->business->name)->assertSee('Próximas');
    Auth::guard('client')->logout();
    $this->get('/mi/citas')->assertRedirect('/mi/entrar');
});

it('descarta envíos de bots que llenan el honeypot', function () {
    bookThrough($this, ['website' => 'http://spam.test'])->assertHasErrors('form');
    expect(Appointment::withoutGlobalScopes()->count())->toBe(0);
});

it('avisa si el horario se ocupó mientras el cliente llenaba sus datos', function () {
    Auth::guard('client')->login(clientAccount());
    $component = Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->call('selectService', $this->service->id)
        ->call('selectDate', '2026-12-08')
        ->call('selectSlot', '09:00');

    // Otra persona reserva primero.
    app(BookAppointment::class)->handle($this->business, $this->service, $this->staff, sv('2026-12-08 09:00'), ['name' => 'Otro', 'phone' => '7000-9999']);

    $this->travel(5)->seconds();
    $component->call('book')->assertSet('step', 'time')->assertHasErrors('slot');
});

it('muestra reservas pausadas si la suscripción venció', function () {
    $this->business->update(['trial_ends_at' => now()->subDays(30)]);

    $this->get('/r/clinica-prueba')->assertOk()->assertSee('Las reservas en línea están pausadas');
});

it('la reserva en línea queda como solicitud: el cliente no puede confirmarla', function () {
    bookThrough($this);
    $appointment = Appointment::withoutGlobalScopes()->sole();

    expect($appointment->status)->toBe(AppointmentStatus::Pending);
    Queue::assertPushed(SendAppointmentMessage::class, fn ($job) => $job->template === MessageTemplate::BookingRequest);

    $this->get('/c/'.$appointment->public_token)->assertOk()
        ->assertSee('Esperando confirmación')
        ->assertDontSee('Confirmar mi asistencia');

    expect(method_exists(ManageAppointment::class, 'confirm'))->toBeFalse();
});

it('solo el negocio confirma, y entonces se avisa al cliente', function () {
    bookThrough($this);
    $appointment = Appointment::withoutGlobalScopes()->sole();

    app(ConfirmAppointment::class)->handle($appointment);

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Confirmed)
        ->and($appointment->fresh()->confirmed_via)->toBe('panel');
    Queue::assertPushed(SendAppointmentMessage::class, fn ($job) => $job->template === MessageTemplate::BookingConfirmation);
    $this->get('/c/'.$appointment->public_token)->assertSee('Confirmada por el negocio');
});

it('el cliente retira su solicitud con su enlace', function () {
    bookThrough($this);
    $appointment = Appointment::withoutGlobalScopes()->sole();

    Livewire::test(ManageAppointment::class, ['token' => $appointment->public_token])->call('cancel');
    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
});

it('el cliente no puede cancelar con menos anticipación de la permitida', function () {
    bookThrough($this);
    $appointment = Appointment::withoutGlobalScopes()->sole();
    $this->travelTo(sv('2026-12-08 07:00')); // 2 h antes; la regla por defecto son 4 h

    Livewire::test(ManageAppointment::class, ['token' => $appointment->public_token])->call('cancel');
    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Pending);
});

it('el cliente reprograma su cita desde el enlace', function () {
    bookThrough($this);
    $appointment = Appointment::withoutGlobalScopes()->sole();

    Livewire::test(ManageAppointment::class, ['token' => $appointment->public_token])
        ->call('startReschedule')
        ->call('selectDate', '2026-12-09')
        ->call('reschedule', '10:30')
        ->assertHasNoErrors();

    expect($appointment->fresh()->localStart()->format('Y-m-d H:i'))->toBe('2026-12-09 10:30');
});

it('un token inválido da 404', function () {
    $this->get('/c/'.str_repeat('a', 40))->assertNotFound();
    $this->get('/c/corto')->assertNotFound();
});

it('sirve el manifest de la PWA con el color del negocio', function () {
    $this->getJson('/r/clinica-prueba/manifest.webmanifest')
        ->assertOk()
        ->assertJsonPath('theme_color', $this->business->brand_color)
        ->assertJsonPath('display', 'standalone');
});

it('avisa al dueño en el panel cuando alguien reserva en línea', function () {
    $owner = user($this->business);

    bookThrough($this)->assertSet('step', 'done');

    expect($owner->notifications()->count())->toBe(1)
        ->and($owner->notifications()->first()->data['title'])->toContain('Nueva solicitud de cita');

    $this->actingAs($owner)->get('/app/clinica-prueba/citas?tab=en_linea')->assertOk();
});

// ---- Seguridad contra reservas a lo loco ----

function tryBook($test, string $date, string $time = '09:00')
{
    return Livewire::test(BookingPage::class, ['slug' => 'clinica-prueba'])
        ->call('selectService', $test->service->id)->call('selectDate', $date)->call('selectSlot', $time)
        ->tap(fn () => $test->travel(5)->seconds())
        ->call('book');
}

it('no deja pedir dos citas el mismo día en el mismo negocio', function () {
    bookThrough($this)->assertSet('step', 'done');

    tryBook($this, '2026-12-08', '11:00')->assertHasErrors('form');
    expect(Appointment::withoutGlobalScopes()->count())->toBe(1);
});

it('no deja tener más de 3 solicitudes sin confirmar en total', function () {
    $this->business->update(['settings' => ['max_active_per_client' => 10]]);
    Auth::guard('client')->login(clientAccount());

    foreach (['2026-12-08', '2026-12-09', '2026-12-10'] as $d) {
        tryBook($this, $d)->assertSet('step', 'done');
    }

    tryBook($this, '2026-12-11')->assertHasErrors('form');
    expect(Appointment::withoutGlobalScopes()->count())->toBe(3);
});

it('un cliente bloqueado por el negocio no puede pedir citas en línea', function () {
    $client = clientAccount();
    Auth::guard('client')->login($client);
    Customer::withoutGlobalScopes()->create([
        'business_id' => $this->business->id, 'client_account_id' => $client->id, 'name' => $client->name, 'phone' => $client->phone, 'blocked_at' => now(),
    ]);

    tryBook($this, '2026-12-08')->assertHasErrors('form');
    expect(Appointment::withoutGlobalScopes()->count())->toBe(0);
});

it('se bloquea solo al llegar a 3 inasistencias', function () {
    bookThrough($this);
    $customer = Appointment::withoutGlobalScopes()->sole()->customer;
    $customer->update(['no_show_count' => 2]);

    $this->travelTo(sv('2026-12-08 12:00'));
    app(MarkAppointmentOutcome::class)->handle(Appointment::withoutGlobalScopes()->sole(), AppointmentStatus::NoShow);

    expect($customer->fresh()->blocked_at)->not->toBeNull()
        ->and($customer->fresh()->block_reason)->toContain('3 veces');
});

it('quien cancela muchas citas seguidas queda en pausa una semana', function () {
    $this->business->update(['settings' => ['max_active_per_client' => 10]]);
    Auth::guard('client')->login(clientAccount());

    foreach (['2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11'] as $d) {
        tryBook($this, $d)->assertSet('step', 'done');
        $a = Appointment::withoutGlobalScopes()->latest('id')->first();
        Livewire::test(ManageAppointment::class, ['token' => $a->public_token])->call('cancel');
    }

    tryBook($this, '2026-12-12')->assertHasErrors('form');
});
