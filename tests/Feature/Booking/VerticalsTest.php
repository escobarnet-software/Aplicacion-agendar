<?php

use App\Actions\BookAppointment;
use App\Actions\BookStay;
use App\Actions\CancelAppointment;
use App\Actions\PlaceOrder;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\BusinessType;
use App\Enums\MessageTemplate;
use App\Enums\OrderStatus;
use App\Exceptions\SlotUnavailableException;
use App\Jobs\SendOrderMessage;
use App\Livewire\Booking\BookingPage;
use App\Livewire\Booking\OrderPage;
use App\Livewire\Booking\StayBooking;
use App\Models\Appointment;
use App\Models\ClientAccount;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\AvailabilityService;
use App\Services\OrderService;
use App\Services\StayAvailability;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
});

function loginClient(array $attrs = []): ClientAccount
{
    $c = ClientAccount::create(array_merge(['name' => 'Ana Rivas', 'phone' => '+50370001234', 'dui' => '01234567-8', 'password' => 'password123'], $attrs));
    $c->markVerified();
    Auth::guard('client')->login($c);

    return $c;
}

// ---- Restaurante: mesas ----

it('un restaurante pide personas y aparta la mesa más pequeña donde caben', function () {
    $r = business(['slug' => 'la-terraza', 'type' => BusinessType::Restaurant, 'settings' => ['min_notice_minutes' => 0]]);
    $t2 = staffMember($r, [['12:00', '22:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Mesa 1', 'capacity' => 2]);
    $t4 = staffMember($r, [['12:00', '22:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Mesa 2', 'capacity' => 4]);
    $t8 = staffMember($r, [['12:00', '22:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Mesa 3', 'capacity' => 8]);
    service($r, 90, 15, [$t2, $t4, $t8], ['name' => 'Reserva de mesa', 'price' => 0]);
    loginClient();

    Livewire::test(BookingPage::class, ['slug' => 'la-terraza'])
        ->assertSet('step', 'party')
        ->assertSee('¿Cuántas personas van?')
        ->call('selectParty', 3)
        ->assertSet('step', 'time')
        ->call('selectDate', '2026-12-08')
        ->call('selectSlot', '19:00')
        ->set('occasion', 'Cumpleaños')
        ->tap(fn () => $this->travel(5)->seconds())
        ->call('book')
        ->assertSet('step', 'done');

    $a = Appointment::withoutGlobalScopes()->sole();
    expect($a->staff_id)->toBe($t4->id)            // la de 4, no la de 8
        ->and($a->party_size)->toBe(3)
        ->and($a->details['occasion'])->toBe('Cumpleaños')
        ->and($a->status)->toBe(AppointmentStatus::Pending);
});

it('si la mesa adecuada está ocupada usa la siguiente que alcance; si ninguna alcanza, no hay horario', function () {
    $r = business(['slug' => 'la-terraza', 'type' => BusinessType::Restaurant, 'settings' => ['min_notice_minutes' => 0, 'max_active_per_client' => 10]]);
    $t4 = staffMember($r, [['12:00', '22:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Mesa 2', 'capacity' => 4]);
    $t8 = staffMember($r, [['12:00', '22:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Mesa 3', 'capacity' => 8]);
    $svc = service($r, 90, 0, [$t4, $t8], ['name' => 'Reserva de mesa']);

    app(BookAppointment::class)->handle($r, $svc, $t4, sv('2026-12-08 19:00'), ['name' => 'Otro', 'phone' => '7000-1111'], partySize: 4);

    $slots = app(AvailabilityService::class)->slotsForDay($r, $svc, null, '2026-12-08', true, 4);
    expect(collect($slots)->firstWhere('time', '19:00')['staff_id'])->toBe($t8->id);

    // 4 + 8 = 12 sillas en total: 13 personas no caben ni juntando mesas.
    expect(app(AvailabilityService::class)->slotsForDay($r, $svc, null, '2026-12-08', true, 13))->toBe([]);
});

// ---- Espacios: canchas ----

it('una cancha se reserva por tarifa y espacio, sin choques', function () {
    $c = business(['slug' => 'futbol-5', 'type' => BusinessType::SportsCourt, 'settings' => ['min_notice_minutes' => 0]]);
    $c1 = staffMember($c, [['06:00', '23:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Cancha 1', 'capacity' => 10]);
    $c2 = staffMember($c, [['06:00', '23:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Cancha 2', 'capacity' => 10]);
    $hour = service($c, 60, 0, [$c1, $c2], ['name' => '1 hora', 'price' => 25]);
    loginClient();

    Livewire::test(BookingPage::class, ['slug' => 'futbol-5'])
        ->assertSet('step', 'service')
        ->assertSee('¿Qué desea reservar?')
        ->call('selectService', $hour->id)
        ->assertSet('step', 'staff')
        ->assertSee('¿Qué espacio prefiere?')
        ->call('selectStaff', (string) $c2->id)
        ->call('selectDate', '2026-12-08')
        ->call('selectSlot', '20:00')
        ->tap(fn () => $this->travel(5)->seconds())
        ->call('book')
        ->assertSet('step', 'done');

    expect(Appointment::withoutGlobalScopes()->sole()->staff_id)->toBe($c2->id);
});

// ---- Hospedaje ----

function hotel(): array
{
    $h = business(['slug' => 'hotel-sol', 'type' => BusinessType::Hotel, 'settings' => ['max_active_per_client' => 5]]);
    $r1 = staffMember($h, [], [], ['name' => 'Hab. 101', 'capacity' => 2]);
    $r2 = staffMember($h, [], [], ['name' => 'Hab. 102', 'capacity' => 2]);
    $f1 = staffMember($h, [], [], ['name' => 'Hab. 201', 'capacity' => 4]);
    $double = service($h, 30, 0, [$r1, $r2], ['name' => 'Doble', 'price' => 60]);
    $family = service($h, 30, 0, [$f1], ['name' => 'Familiar', 'price' => 95]);

    return [$h, $double, $family, $r1, $r2, $f1];
}

it('un hotel abre su propia página de hospedaje', function () {
    [$h] = hotel();
    Livewire::test(BookingPage::class, ['slug' => 'hotel-sol'])->assertRedirect(route('booking.stay', 'hotel-sol'));
    $this->get('/r/hotel-sol/hospedaje')->assertOk()->assertSee('¿Cuándo llega y cuándo se va?');
});

it('reserva una habitación por noches y calcula el total', function () {
    [$h, $double] = hotel();
    expect($double->fresh()->price_unit)->toBe('noche');
    loginClient();

    Livewire::test(StayBooking::class, ['slug' => 'hotel-sol'])
        ->set('checkin', '2026-12-10')->set('checkout', '2026-12-13')->set('guests', 2)
        ->call('search')->assertSet('step', 'room')->assertSee('Doble')->assertSee('$180.00')
        ->call('selectRoomType', $double->id)
        ->tap(fn () => $this->travel(5)->seconds())
        ->call('book')
        ->assertSet('step', 'done');

    $a = Appointment::withoutGlobalScopes()->sole();
    expect($a->nights())->toBe(3)
        ->and((float) $a->price)->toBe(180.0)
        ->and($a->localStart()->format('Y-m-d H:i'))->toBe('2026-12-10 15:00')
        ->and($a->ends_at->setTimezone('America/El_Salvador')->format('Y-m-d H:i'))->toBe('2026-12-13 12:00')
        ->and($a->status)->toBe(AppointmentStatus::Pending);
});

it('no vende la misma habitación dos veces, pero sí permite salir y entrar el mismo día', function () {
    [$h, $double, $family, $r1, $r2] = hotel();
    $stays = app(StayAvailability::class);
    $book = fn ($in, $out) => app(BookStay::class)->handle($h, $double, $in, $out, 2,
        Customer::withoutGlobalScopes()->create(['business_id' => $h->id, 'name' => 'X', 'phone' => '+5037'.rand(1000000, 9999999)]),
        AppointmentSource::Panel);

    $book('2026-12-10', '2026-12-12');
    $book('2026-12-10', '2026-12-12');
    expect($stays->options($h, '2026-12-11', '2026-12-12', 2)->pluck('service.name')->all())->toBe(['Familiar']);

    // Quien sale el 12 a mediodía deja libre la habitación para quien entra el 12 en la tarde.
    expect($stays->options($h, '2026-12-12', '2026-12-14', 2)->firstWhere('service.name', 'Doble')['free'])->toBe(2);

    expect(fn () => $book('2026-12-11', '2026-12-13'))->toThrow(SlotUnavailableException::class);
});

it('valida las fechas de la estadía', function () {
    [$h] = hotel();
    $stays = app(StayAvailability::class);

    expect($stays->validateDates($h, '2026-12-10', '2026-12-10'))->toContain('al menos un día')
        ->and($stays->validateDates($h, '2026-12-01', '2026-12-03'))->toContain('ya pasó')
        ->and($stays->validateDates($h, '2026-12-10', '2027-01-30'))->toContain('hasta 14 noches');
});

// ---- Pedidos para recoger ----

function takeaway(array $settings = []): array
{
    $b = business(['slug' => 'pupuseria', 'type' => BusinessType::TakeAway, 'settings' => array_merge(['orders_open' => '10:00', 'orders_close' => '20:00', 'orders_per_slot' => 2, 'orders_prep_minutes' => 30], $settings)]);
    asTenant($b);
    $p1 = Product::create(['business_id' => $b->id, 'name' => 'Pupusa revuelta', 'category' => 'Pupusas', 'price' => 0.75]);
    $p2 = Product::create(['business_id' => $b->id, 'name' => 'Horchata', 'category' => 'Bebidas', 'price' => 1.50]);

    return [$b, $p1, $p2];
}

it('el cliente arma su pedido, elige hora y queda por confirmar', function () {
    [$b, $p1, $p2] = takeaway();
    loginClient();

    Livewire::test(BookingPage::class, ['slug' => 'pupuseria'])->assertRedirect(route('booking.order', 'pupuseria'));

    Livewire::test(OrderPage::class, ['slug' => 'pupuseria'])
        ->assertSee('Pupusa revuelta')
        ->call('add', $p1->id)->call('add', $p1->id)->call('add', $p1->id)->call('add', $p2->id)
        ->assertSee('$3.75')
        ->call('toPickup')->assertSet('step', 'pickup')
        ->call('selectDate', '2026-12-08')->call('selectTime', '12:30')
        ->set('notes', 'Salsa aparte')
        ->tap(fn () => $this->travel(5)->seconds())
        ->call('place')
        ->assertSet('step', 'done')->assertSee('P-0001');

    $o = Order::withoutGlobalScopes()->with('items')->sole();
    expect((float) $o->total)->toBe(3.75)
        ->and($o->items)->toHaveCount(2)
        ->and($o->status)->toBe(OrderStatus::Received)
        ->and($o->localPickup()->format('Y-m-d H:i'))->toBe('2026-12-08 12:30');
    Queue::assertPushed(SendOrderMessage::class, fn ($j) => $j->template === MessageTemplate::OrderReceived);
});

it('respeta el cupo de pedidos por horario', function () {
    [$b, $p1] = takeaway(['orders_per_slot' => 1]);
    $c = Customer::withoutGlobalScopes()->create(['business_id' => $b->id, 'name' => 'A', 'phone' => '+50370000001']);
    app(PlaceOrder::class)->handle($b, $c, [$p1->id => 2], sv('2026-12-08 12:30'));

    $times = collect(app(OrderService::class)->pickupSlots($b, '2026-12-08'))->pluck('time');
    expect($times)->not->toContain('12:30')->and($times)->toContain('12:45');

    expect(fn () => app(PlaceOrder::class)->handle($b, $c, [$p1->id => 1], sv('2026-12-08 12:30')))
        ->toThrow(SlotUnavailableException::class);
});

it('el negocio confirma y marca listo; se avisa al cliente en cada paso', function () {
    [$b, $p1] = takeaway();
    $c = Customer::withoutGlobalScopes()->create(['business_id' => $b->id, 'name' => 'A', 'phone' => '+50370000001']);
    $o = app(PlaceOrder::class)->handle($b, $c, [$p1->id => 2], sv('2026-12-08 12:30'));

    PlaceOrder::transition($o, OrderStatus::Confirmed);
    PlaceOrder::transition($o, OrderStatus::Ready);

    expect($o->fresh()->status)->toBe(OrderStatus::Ready);
    Queue::assertPushed(SendOrderMessage::class, fn ($j) => $j->template === MessageTemplate::OrderReady);

    $this->get($o->manageUrl())->assertOk()->assertSee('¡Listo! Puede pasar a recogerlo');
});

it('un restaurante con pedidos activados ofrece pedir para llevar', function () {
    $plan = plan(['allows_orders' => true]);
    $r = business(['slug' => 'la-terraza', 'type' => BusinessType::Restaurant, 'plan_id' => $plan->id, 'settings' => ['orders_enabled' => true]]);
    $t = staffMember($r, [['12:00', '22:00']], [0, 1, 2, 3, 4, 5, 6], ['capacity' => 4]);
    service($r, 90, 0, [$t]);

    $this->get('/r/la-terraza')->assertOk()->assertSee('¿Prefiere pedir para llevar?');
    $this->get('/r/la-terraza/pedido')->assertOk();

    $r->update(['settings' => ['orders_enabled' => false]]);
    $this->get('/r/la-terraza/pedido')->assertNotFound();
});

// ---- Grupos grandes: mesas juntas ----

it('un grupo que no cabe en una mesa junta varias (11 personas: mesa de 10 + mesa de 2)', function () {
    $r = business(['slug' => 'la-terraza', 'type' => BusinessType::Restaurant, 'settings' => ['min_notice_minutes' => 0, 'max_party_size' => 20]]);
    $tables = collect([2, 2, 4, 6, 10])->map(fn ($c, $i) => staffMember($r, [['12:00', '22:00']], [0, 1, 2, 3, 4, 5, 6], ['name' => 'Mesa '.($i + 1), 'capacity' => $c]));
    $svc = service($r, 90, 0, $tables->all(), ['name' => 'Reserva de mesa']);
    loginClient();

    Livewire::test(BookingPage::class, ['slug' => 'la-terraza'])
        ->call('selectParty', 11)
        ->assertSet('step', 'time')
        ->call('selectDate', '2026-12-08')
        ->call('selectSlot', '19:00')
        ->tap(fn () => $this->travel(5)->seconds())
        ->call('book')
        ->assertSet('step', 'done');

    $a = Appointment::withoutGlobalScopes()->with('extraTables')->sole();
    expect($a->staff->capacity + $a->extraTables->sum('capacity'))->toBe(12)
        ->and($a->tablesLabel())->toBe('Mesa 5 + Mesa 1');

    // Las mesas juntadas quedan ocupadas: quedan 2 + 4 + 6 = 12 sillas, no alcanza para 13.
    $slots = app(AvailabilityService::class)->slotsForDay($r, $svc, null, '2026-12-08', true, 13);
    expect(collect($slots)->firstWhere('time', '19:00'))->toBeNull();

    // Al cancelar, las mesas se liberan.
    app(CancelAppointment::class)->handle($a);
    $slots = app(AvailabilityService::class)->slotsForDay($r, $svc, null, '2026-12-08', true, 20);
    expect(collect($slots)->firstWhere('time', '19:00')['join'])->toHaveCount(2);
});

it('20 personas en La Terraza demo: se juntan mesas y hay horarios', function () {
    $r = business(['slug' => 'demo-terraza', 'type' => BusinessType::Restaurant, 'settings' => ['min_notice_minutes' => 0, 'max_party_size' => 20]]);
    $caps = [2, 2, 2, 2, 4, 4, 4, 4, 4, 4, 6, 6, 10];
    $tables = collect($caps)->map(fn ($c, $i) => staffMember($r, [['12:00', '22:00']], [0, 2, 3, 4, 5, 6], ['name' => 'Mesa '.($i + 1), 'capacity' => $c]));
    $svc = service($r, 90, 15, $tables->all());

    foreach ([2, 10, 11, 12, 16, 20] as $n) {
        expect(app(AvailabilityService::class)->availableDays($r, $svc, null, sv('2026-12-08 08:00'), 5, $n))->not->toBeEmpty();
    }
});
