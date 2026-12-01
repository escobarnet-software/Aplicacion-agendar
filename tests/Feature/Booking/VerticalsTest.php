<?php

use App\Actions\BookAppointment;
use App\Enums\AppointmentStatus;
use App\Enums\BusinessType;
use App\Livewire\Booking\BookingPage;
use App\Models\Appointment;
use App\Models\ClientAccount;
use App\Services\AvailabilityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
});

function loginClient(array $attrs = []): ClientAccount
{
    $c = ClientAccount::create(array_merge(['name' => 'Ana Rivas', 'phone' => '+50370001234', 'dui' => '01234567-8', 'password' => 'password123'], $attrs));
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

    expect(app(AvailabilityService::class)->slotsForDay($r, $svc, null, '2026-12-08', true, 12))->toBe([]);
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
