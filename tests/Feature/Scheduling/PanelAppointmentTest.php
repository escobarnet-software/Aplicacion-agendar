<?php

use App\Enums\AppointmentStatus;
use App\Enums\BusinessType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\App\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\App\Resources\Orders\Pages\CreateOrder;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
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
