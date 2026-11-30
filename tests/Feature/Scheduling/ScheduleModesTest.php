<?php

use App\Enums\TimeOffReason;
use App\Enums\UserRole;
use App\Models\ScheduleRequest;
use App\Models\Staff;
use App\Models\WorkingHour;
use App\Services\AvailabilityService;
use App\Services\ScheduleService;

beforeEach(function () {
    $this->business = business();
    $this->schedules = app(ScheduleService::class);
});

it('el horario fijo del negocio se aplica a los profesionales en modo fijo', function () {
    $fixed = Staff::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'name' => 'Fijo']);
    $custom = staffMember($this->business, [['10:00', '14:00']], [2], ['schedule_mode' => Staff::MODE_CUSTOM]);

    $this->schedules->setBusinessHours($this->business, [
        ['day_of_week' => 2, 'starts_at' => '07:00', 'ends_at' => '12:00'],
        ['day_of_week' => 2, 'starts_at' => '13:00', 'ends_at' => '16:00'],
    ]);

    expect(WorkingHour::withoutGlobalScopes()->where('staff_id', $fixed->id)->count())->toBe(2)
        ->and(WorkingHour::withoutGlobalScopes()->where('staff_id', $custom->id)->value('starts_at'))->toStartWith('10:00');

    $service = service($this->business, 30, 0, [$fixed]);
    $slots = array_column(app(AvailabilityService::class)->slotsForDay($this->business->fresh(), $service, $fixed, '2026-12-08'), 'time');
    expect($slots)->toContain('07:00')->not->toContain('12:00')->toContain('13:00');
});

it('rechaza bloques que se cruzan o terminan antes de empezar', function () {
    $this->schedules->normalize([
        ['day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '12:00'],
        ['day_of_week' => 1, 'starts_at' => '11:00', 'ends_at' => '15:00'],
    ]);
})->throws(InvalidArgumentException::class);

it('el profesional propone su horario y el dueño lo aprueba', function () {
    $owner = user($this->business);
    $proUser = user($this->business, UserRole::Professional);
    $staff = staffMember($this->business, attrs: ['user_id' => $proUser->id]);

    $request = $this->schedules->propose($staff, [['day_of_week' => 3, 'starts_at' => '09:00', 'ends_at' => '13:00']], 'Estudio por las tardes', $proUser);

    expect($owner->notifications()->count())->toBe(1)
        ->and($request->status)->toBe(ScheduleRequest::PENDING)
        ->and(WorkingHour::withoutGlobalScopes()->where('staff_id', $staff->id)->count())->toBe(6); // sin cambios aún

    $this->schedules->approve($request->fresh(), $owner);

    expect($staff->fresh()->schedule_mode)->toBe(Staff::MODE_CUSTOM)
        ->and(WorkingHour::withoutGlobalScopes()->where('staff_id', $staff->id)->count())->toBe(1)
        ->and($proUser->notifications()->first()->data['title'])->toBe('Su horario fue aprobado');
});

it('el dueño puede rechazar la propuesta con un motivo', function () {
    $owner = user($this->business);
    $proUser = user($this->business, UserRole::Professional);
    $staff = staffMember($this->business, attrs: ['user_id' => $proUser->id]);
    $request = $this->schedules->propose($staff, [['day_of_week' => 6, 'starts_at' => '08:00', 'ends_at' => '10:00']], null, $proUser);

    $this->schedules->reject($request, $owner, 'Necesitamos cubrir los sábados completos');

    expect($request->fresh()->status)->toBe(ScheduleRequest::REJECTED)
        ->and(WorkingHour::withoutGlobalScopes()->where('staff_id', $staff->id)->count())->toBe(6);
});

it('solo el profesional ve Mi horario y solo el dueño ve las solicitudes', function () {
    $proUser = user($this->business, UserRole::Professional);
    staffMember($this->business, attrs: ['user_id' => $proUser->id]);
    $slug = $this->business->slug;

    $this->actingAs($proUser)->get("/app/{$slug}/mi-horario")->assertOk();
    $this->actingAs($proUser)->get("/app/{$slug}/solicitudes-horario")->assertForbidden();
});

it('el dueño ve la bandeja de solicitudes de horario', function () {
    $this->actingAs(user($this->business))->get('/app/'.$this->business->slug.'/solicitudes-horario')->assertOk();
});

it('incluye Incapacidad entre los motivos de ausencia', function () {
    expect(TimeOffReason::Sickness->getLabel())->toBe('Incapacidad');
});
