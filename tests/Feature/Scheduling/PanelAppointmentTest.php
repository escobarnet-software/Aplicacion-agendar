<?php

use App\Enums\AppointmentStatus;
use App\Enums\BusinessType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\App\Pages\BusinessSettings;
use App\Filament\App\Pages\Onboarding;
use App\Filament\App\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\App\Resources\Orders\Pages\CreateOrder;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Models\Staff;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->business = business();
    $this->staff = staffMember($this->business); // lun-sáb 8:00-17:00
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $this->customer = Customer::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'name' => 'Rosa Martínez', 'phone' => '+50371234567']);
    asTenant($this->business);
});

function inPanel($test, $user): void
{
    $test->actingAs($user);
    Filament::setCurrentPanel('app');
    Filament::setTenant($test->business);
}

it('el dueño crea una cita en un horario libre y queda confirmada', function () {
    inPanel($this, user($this->business));

    Livewire::test(CreateAppointment::class)
        ->fillForm(['customer_id' => $this->customer->id, 'service_id' => $this->service->id, 'date' => '2026-12-08', 'slot' => '10:00|'.$this->staff->id])
        ->call('create')
        ->assertHasNoFormErrors();

    $a = Appointment::withoutGlobalScopes()->sole();
    expect($a->status)->toBe(AppointmentStatus::Confirmed)
        ->and($a->localStart()->format('Y-m-d H:i'))->toBe('2026-12-08 10:00');
});

it('el profesional crea citas en su propia agenda', function () {
    $pro = user($this->business, UserRole::Professional);
    $this->staff->update(['user_id' => $pro->id]);
    inPanel($this, $pro);

    Livewire::test(CreateAppointment::class)
        ->assertSchemaStateSet(['staff_id' => $this->staff->id])
        ->fillForm(['customer_id' => $this->customer->id, 'service_id' => $this->service->id, 'date' => '2026-12-08', 'slot' => '11:00|'.$this->staff->id])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Appointment::withoutGlobalScopes()->sole()->staff_id)->toBe($this->staff->id);
});

it('al tocar una hora en la agenda, esa hora se conserva al elegir el servicio', function () {
    inPanel($this, user($this->business));

    Livewire::withQueryParams(['fecha' => '2026-12-08', 'hora' => '09:30', 'profesional' => $this->staff->id])
        ->test(CreateAppointment::class)
        ->fillForm(['service_id' => $this->service->id])
        ->assertSchemaStateSet(['slot' => '09:30|'.$this->staff->id]);
});

it('el negocio puede poner una cita fuera del horario normal («Otra hora»)', function () {
    inPanel($this, user($this->business));

    Livewire::test(CreateAppointment::class)
        ->fillForm(['customer_id' => $this->customer->id, 'service_id' => $this->service->id, 'staff_id' => $this->staff->id,
            'date' => '2026-12-08', 'mode' => 'manual', 'manual_time' => '19:00'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Appointment::withoutGlobalScopes()->sole()->localStart()->format('H:i'))->toBe('19:00');
});

it('«Otra hora» igual impide que choque con otra cita y explica por qué', function () {
    inPanel($this, user($this->business));
    $fill = ['customer_id' => $this->customer->id, 'service_id' => $this->service->id, 'staff_id' => $this->staff->id,
        'date' => '2026-12-08', 'mode' => 'manual', 'manual_time' => '19:00'];

    Livewire::test(CreateAppointment::class)->fillForm($fill)->call('create');
    Livewire::test(CreateAppointment::class)->fillForm(array_merge($fill, ['manual_time' => '19:15']))->call('create')
        ->assertNotified('No se pudo crear la cita');

    expect(Appointment::withoutGlobalScopes()->count())->toBe(1);
});

it('sin hora elegida avisa con un mensaje claro', function () {
    inPanel($this, user($this->business));

    Livewire::test(CreateAppointment::class)
        ->fillForm(['customer_id' => $this->customer->id, 'service_id' => $this->service->id, 'date' => '2026-12-08'])
        ->call('create')
        ->assertHasFormErrors(['slot' => 'required']);
});

it('un hotel crea una reserva desde el panel con entrada y salida', function () {
    $h = business(['type' => BusinessType::Hotel]);
    $room = staffMember($h, [], [], ['name' => 'Hab. 101', 'capacity' => 2]);
    $type = service($h, 30, 0, [$room], ['name' => 'Doble', 'price' => 50]);
    $guest = Customer::withoutGlobalScopes()->create(['business_id' => $h->id, 'name' => 'Luis Pérez', 'phone' => '+50371112233']);
    $this->business = $h;
    asTenant($h);
    inPanel($this, user($h));

    Livewire::test(CreateAppointment::class)
        ->fillForm(['customer_id' => $guest->id, 'service_id' => $type->id, 'checkin' => '2026-12-20', 'checkout' => '2026-12-22', 'guests' => 2])
        ->call('create')
        ->assertHasNoFormErrors();

    $a = Appointment::withoutGlobalScopes()->where('business_id', $h->id)->sole();
    expect($a->status)->toBe(AppointmentStatus::Confirmed)->and((float) $a->price)->toBe(100.0)->and($a->staff_id)->toBe($room->id);
});

it('el panel de una pupusería muestra Pedidos y Menú, y anota un pedido confirmado', function () {
    $b = business(['type' => BusinessType::TakeAway]);
    $this->business = $b;
    asTenant($b);
    $p = Product::create(['business_id' => $b->id, 'name' => 'Pupusa', 'price' => 1]);
    $c = Customer::withoutGlobalScopes()->create(['business_id' => $b->id, 'name' => 'Rosa', 'phone' => '+50371234500']);
    $owner = user($b);
    inPanel($this, $owner);

    $this->get('/app/'.$b->slug.'/pedidos')->assertOk();
    $this->get('/app/'.$b->slug.'/menu')->assertOk();

    Livewire::test(CreateOrder::class)
        ->fillForm(['customer_id' => $c->id, 'items' => [['product_id' => $p->id, 'quantity' => 4]], 'date' => '2026-12-08', 'time' => '13:00'])
        ->call('create')
        ->assertHasNoFormErrors();

    $o = Order::withoutGlobalScopes()->sole();
    expect($o->status)->toBe(OrderStatus::Confirmed)->and((float) $o->total)->toBe(4.0);
});

it('la configuración abre para cada rubro con su pestaña de anticipos', function (BusinessType $type) {
    $b = business(['type' => $type, 'deposits_enabled' => true]);
    $this->actingAs(user($b))->get('/app/'.$b->slug.'/configuracion')->assertOk()->assertSee('Anticipos');
})->with([BusinessType::Hotel, BusinessType::TakeAway, BusinessType::Restaurant, BusinessType::SportsCourt]);

it('guarda la configuración del anticipo', function () {
    $b = business(['type' => BusinessType::SportsCourt, 'deposits_enabled' => true]);
    $this->business = $b;
    asTenant($b);
    inPanel($this, user($b));

    Livewire::test(BusinessSettings::class)
        ->fillForm(['settings.deposit_required' => true, 'settings.deposit_percent' => 50, 'settings.deposit_link' => 'https://pagos.ejemplo.com/cancha'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($b->fresh()->setting('deposit_percent'))->toBe(50)
        ->and($b->fresh()->depositFor(25))->toBe(12.5);
});

it('sin permiso de anticipos no se cobra aunque esté configurado', function () {
    $b = business(['settings' => ['deposit_required' => true, 'deposit_percent' => 50]]);
    expect($b->depositFor(40))->toBe(0.0);
    $b->update(['deposits_enabled' => true]);
    expect($b->fresh()->depositFor(40))->toBe(20.0)
        ->and($b->fresh()->depositFor(40, 5.0))->toBe(5.0);
});

// ---- Configuración inicial por rubro ----

function onboard($test, BusinessType $type): Business
{
    $b = business(['type' => $type, 'onboarded_at' => null, 'plan_id' => plan(['max_staff' => 30])->id]);
    $test->business = $b;
    asTenant($b);
    inPanel($test, user($b));

    Livewire::test(Onboarding::class)->call('finish')->assertHasNoErrors();

    return $b->fresh();
}

it('un restaurante queda listo con mesas de 2, 4 y 6 y su horario', function () {
    $b = onboard($this, BusinessType::Restaurant);
    $tables = Staff::withoutGlobalScopes()->where('business_id', $b->id)->get();

    expect($tables)->toHaveCount(12)
        ->and($tables->pluck('capacity')->unique()->sort()->values()->all())->toBe([2, 4, 6])
        ->and(Service::withoutGlobalScopes()->where('business_id', $b->id)->sole()->duration_minutes)->toBe(90)
        ->and($b->onboarded_at)->not->toBeNull();
});

it('un hotel queda listo con sus habitaciones por tipo', function () {
    $b = onboard($this, BusinessType::Hotel);
    $types = Service::withoutGlobalScopes()->where('business_id', $b->id)->withCount('staff')->get();

    expect($types->pluck('staff_count', 'name')->all())->toBe(['Habitación doble' => 6, 'Habitación familiar' => 2])
        ->and($types->first()->price_unit)->toBe('noche');
});

it('una pupusería queda lista con su menú y horario de pedidos', function () {
    $b = onboard($this, BusinessType::TakeAway);

    expect(Product::withoutGlobalScopes()->where('business_id', $b->id)->count())->toBe(3)
        ->and($b->setting('orders_open'))->toBe('08:00')
        ->and($b->setting('orders_days'))->toContain(0);
});

it('canchas: espacios con todas sus tarifas', function () {
    $b = onboard($this, BusinessType::SportsCourt);
    $c = Staff::withoutGlobalScopes()->where('business_id', $b->id)->withCount('services')->get();

    expect($c)->toHaveCount(2)->and($c->first()->services_count)->toBe(2);
});

it('el panel de cada rubro abre todas sus secciones', function (BusinessType $type, array $pages) {
    $b = business(['type' => $type, 'plan_id' => plan(['allows_orders' => true])->id, 'settings' => ['orders_enabled' => true]]);
    $t = staffMember($b, [['08:00', '20:00']], [1, 2, 3, 4, 5], ['capacity' => 4]);
    service($b, 60, 0, [$t]);
    $this->actingAs(user($b));

    foreach ($pages as $page) {
        $this->get('/app/'.$b->slug.($page ? '/'.$page : ''))->assertOk();
    }
})->with([
    'restaurante' => [BusinessType::Restaurant, ['', 'agenda', 'citas', 'citas/nueva', 'profesionales', 'servicios', 'pedidos', 'menu', 'clientes']],
    'hotel' => [BusinessType::Hotel, ['', 'agenda', 'citas', 'citas/nueva', 'profesionales', 'servicios', 'clientes']],
    'canchas' => [BusinessType::SportsCourt, ['', 'agenda', 'citas', 'citas/nueva', 'profesionales', 'servicios']],
    'pupusería' => [BusinessType::TakeAway, ['', 'pedidos', 'pedidos/nuevo', 'menu', 'clientes']],
]);
