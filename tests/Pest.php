<?php

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\Business;
use App\Models\Plan;
use App\Models\Service;
use App\Models\Staff;
use App\Models\User;
use App\Models\WorkingHour;
use App\Support\CurrentBusiness;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Lunes 7 de diciembre de 2026, 6:00 a. m. en El Salvador (12:00 UTC).
        $this->travelTo(CarbonImmutable::parse('2026-12-07 06:00', 'America/El_Salvador'));
    })
    ->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Ayudantes para armar escenarios
|--------------------------------------------------------------------------
*/

function sv(string $datetime): CarbonImmutable
{
    return CarbonImmutable::parse($datetime, 'America/El_Salvador');
}

function plan(array $attrs = []): Plan
{
    return Plan::create(array_merge([
        'name' => 'Pro',
        'slug' => 'pro-'.uniqid(),
        'monthly_price' => 35,
        'max_staff' => 5,
        'max_messages_per_month' => 100,
    ], $attrs));
}

function business(array $attrs = []): Business
{
    $business = Business::create(array_merge([
        'name' => 'Negocio '.uniqid(),
        'type' => BusinessType::Dental,
        'phone' => '+50370000000',
        'plan_id' => plan()->id,
        'trial_ends_at' => now()->addDays(14),
        'onboarded_at' => now(),
        'settings' => ['min_notice_minutes' => 0, 'slot_interval' => 30],
    ], $attrs));

    return $business->fresh();
}

function user(Business $business, UserRole $role = UserRole::Owner, array $attrs = []): User
{
    return User::create(array_merge([
        'business_id' => $business->id,
        'name' => 'Carla Beatriz Méndez',
        'email' => uniqid().'@prueba.test',
        'password' => 'password123',
        'role' => $role,
        'email_verified_at' => now(),
    ], $attrs));
}

/** Profesional con horario L–S de 8:00 a 17:00 (o los bloques indicados). */
function staffMember(Business $business, array $blocks = [['08:00', '17:00']], array $days = [1, 2, 3, 4, 5, 6], array $attrs = []): Staff
{
    $staff = Staff::withoutGlobalScopes()->create(array_merge([
        'business_id' => $business->id,
        'name' => 'Prof '.uniqid(),
    ], $attrs));

    foreach ($days as $day) {
        foreach ($blocks as [$start, $end]) {
            WorkingHour::withoutGlobalScopes()->create([
                'business_id' => $business->id,
                'staff_id' => $staff->id,
                'day_of_week' => $day,
                'starts_at' => $start,
                'ends_at' => $end,
            ]);
        }
    }

    return $staff;
}

function service(Business $business, int $duration = 30, int $buffer = 0, array $staff = [], array $attrs = []): Service
{
    $service = Service::withoutGlobalScopes()->create(array_merge([
        'business_id' => $business->id,
        'name' => 'Servicio '.uniqid(),
        'duration_minutes' => $duration,
        'buffer_minutes' => $buffer,
        'price' => 25,
    ], $attrs));

    $service->staff()->sync(collect($staff)->pluck('id'));

    return $service;
}

function asTenant(Business $business): void
{
    app(CurrentBusiness::class)->set($business);
}
