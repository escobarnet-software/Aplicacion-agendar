<?php

use App\Enums\AppointmentStatus;
use App\Exports\BusinessExports;
use App\Imports\BusinessImporter;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Staff;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->business = business(['name' => 'Clínica Prueba']);
    $this->staff = staffMember($this->business, days: [0, 1, 2, 3, 4, 5, 6], attrs: ['name' => 'Dra. Ana López']);
    $this->service = service($this->business, 30, 0, [$this->staff], ['name' => 'Limpieza dental', 'price' => 35]);
});

function excelTmp(string $ext): string
{
    return sys_get_temp_dir().'/'.uniqid('xls').'.'.$ext;
}

it('exporta las citas con hoja general, resumen y una hoja por mes', function () {
    $c = Customer::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'name' => 'Luis', 'phone' => '+50370001111']);
    foreach (['2026-11-10 09:00' => 'completada', '2026-12-08 10:00' => 'pendiente', '2026-12-09 10:00' => 'no_asistio'] as $at => $st) {
        Appointment::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'customer_id' => $c->id, 'staff_id' => $this->staff->id, 'service_id' => $this->service->id, 'starts_at' => sv($at), 'ends_at' => sv($at)->addMinutes(30), 'status' => $st, 'price' => 35]);
    }
    asTenant($this->business);

    $path = excelTmp('xlsx');
    BusinessExports::for($this->business)->appointments()->save($path);
    $book = IOFactory::load($path);

    expect($book->getSheetNames())->toBe(['General', 'Resumen por mes', 'Noviembre 2026', 'Diciembre 2026'])
        ->and($book->getSheet(0)->getCell('A1')->getValue())->toBe('Clínica Prueba')
        ->and($book->getSheet(0)->getCell('A5')->getValue())->toBe('Fecha')
        ->and($book->getSheetByName('Diciembre 2026')->getCell('D6')->getValue())->toBe('Luis')
        ->and($book->getSheetByName('Resumen por mes')->getCell('B7')->getValue())->toBe(2);
});

it('exporta clientes, servicios, profesionales y ausencias sin errores', function () {
    asTenant($this->business);
    $e = BusinessExports::for($this->business);

    foreach ([$e->customers(), $e->catalog('services'), $e->catalog('staff'), $e->timeOff()] as $report) {
        $path = excelTmp('xlsx');
        $report->save($path);
        expect(IOFactory::load($path)->getSheet(0)->getTitle())->toBe('General');
    }
});

it('importa clientes desde un CSV separado por punto y coma', function () {
    $path = excelTmp('csv');
    file_put_contents($path, "Nombre;Teléfono;Correo;Acepta WhatsApp\nAna Rivas;7000-2222;ana@correo.com;Sí\nSin Teléfono;;;\n");

    $importer = new BusinessImporter($this->business);
    $importer->customers($importer->read($path));

    expect($importer->created)->toBe(1)
        ->and($importer->errors)->toHaveCount(1)
        ->and(Customer::withoutGlobalScopes()->sole()->phone)->toBe('+50370002222')
        ->and(Customer::withoutGlobalScopes()->sole()->whatsapp_consent_at)->not->toBeNull();
});

it('importa citas desde Excel y reporta choques de horario', function () {
    $book = new Spreadsheet;
    $book->getActiveSheet()->fromArray([
        ['Fecha', 'Hora', 'Cliente', 'Teléfono', 'Servicio', 'Profesional', 'Estado'],
        ['10/12/2026', '9:30', 'Ana Rivas', '7000-2222', 'Limpieza dental', 'Dra. Ana López', 'Confirmada'],
        ['10/12/2026', '9:40', 'Otro', '7000-3333', 'Limpieza dental', 'Dra. Ana López', ''],
        ['10/12/2026', '2:00 p. m.', 'Pedro', '7000-4444', 'Limpieza dental', 'Dra. Ana López', 'Atendida'],
        ['10/12/2026', '11:00', 'Nadie', '7000-5555', 'No existe', 'Dra. Ana López', ''],
    ]);
    $path = excelTmp('xlsx');
    (new Xlsx($book))->save($path);

    $importer = new BusinessImporter($this->business);
    $importer->appointments($importer->read($path));

    $apps = Appointment::withoutGlobalScopes()->orderBy('starts_at')->get();
    expect($importer->created)->toBe(2)
        ->and($importer->errors)->toHaveCount(2)
        ->and($apps[0]->localStart()->format('H:i'))->toBe('09:30')
        ->and($apps[0]->status)->toBe(AppointmentStatus::Confirmed)
        ->and($apps[1]->localStart()->format('H:i'))->toBe('14:00')
        ->and($apps[1]->status)->toBe(AppointmentStatus::Completed);
});

it('importa profesionales y les asigna servicios', function () {
    $path = excelTmp('csv');
    file_put_contents($path, "Nombre,Especialidad,Color,Servicios\nDr. Pablo,Endodoncia,#DB2777,Limpieza dental\n");

    $importer = new BusinessImporter($this->business);
    $importer->staff($importer->read($path));

    $pablo = Staff::withoutGlobalScopes()->where('name', 'Dr. Pablo')->sole();
    expect($pablo->color)->toBe('#DB2777')->and($pablo->services()->pluck('name')->all())->toBe(['Limpieza dental']);
});
