<?php

use App\Exports\BusinessExports;
use App\Livewire\Booking\BookingPage;
use App\Models\Appointment;
use App\Models\BookingSearch;
use App\Models\Customer;
use App\Services\DemandReport;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->business = business(['slug' => 'demanda']);
    $this->staff = staffMember($this->business, days: [0, 1, 2, 3, 4, 5, 6]);
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $c = Customer::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'name' => 'C', 'phone' => '+50370001111']);
    // Martes 1 dic 9:00 y 10:00, miércoles 2 dic 9:00
    foreach (['2026-12-01 09:00', '2026-12-01 10:00', '2026-12-02 09:00'] as $at) {
        Appointment::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'customer_id' => $c->id, 'staff_id' => $this->staff->id, 'service_id' => $this->service->id, 'starts_at' => sv($at), 'ends_at' => sv($at)->addMinutes(30), 'status' => 'completada']);
    }
});

it('cuenta las citas solicitadas por día y por hora', function () {
    $r = DemandReport::for($this->business, sv('2026-11-01'), sv('2026-12-31'));

    expect(collect($r->byWeekday())->firstWhere('day', 'Martes')['requested'])->toBe(2)
        ->and(collect($r->byHour())->firstWhere('hour', '9:00 a. m.')['requested'])->toBe(2)
        ->and($r->summary()['busiest_day'])->toBe('Martes')
        ->and($r->summary()['peak_hour'])->toBe('9:00 a. m.');
});

it('registra los días que los clientes buscan en la página de reservas', function () {
    Livewire::test(BookingPage::class, ['slug' => 'demanda'])
        ->call('selectService', $this->service->id)
        ->call('selectDate', '2026-12-09');

    expect(BookingSearch::withoutGlobalScopes()->count())->toBe(2)
        ->and(BookingSearch::withoutGlobalScopes()->latest('id')->first()->searched_date->toDateString())->toBe('2026-12-09');

    $miercoles = collect(DemandReport::for($this->business, sv('2026-12-01'), sv('2026-12-31'))->byWeekday())->firstWhere('day', 'Miércoles');
    expect($miercoles['searched'])->toBe(1);
});

it('genera el reporte personalizado con citas, clientes y demanda', function () {
    asTenant($this->business);
    $path = sys_get_temp_dir().'/'.uniqid().'.xlsx';
    BusinessExports::for($this->business)->custom('2026-11-01', '2026-12-31')->save($path);

    expect(IOFactory::load($path)->getSheetNames())->toContain('General', 'Clientes nuevos', 'Demanda por día', 'Demanda por hora', 'Mapa de calor', 'Diciembre 2026');
});
