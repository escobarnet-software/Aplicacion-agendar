<?php

namespace Database\Seeders;

use App\Actions\BookAppointment;
use App\Actions\BookStay;
use App\Actions\PlaceOrder;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\BusinessType;
use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\TimeOffReason;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\ClientAccount;
use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\MessageUsage;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Service;
use App\Models\Staff;
use App\Models\TimeOff;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WorkingHour;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos de demostración para enseñar el producto a prospectos:
 * una clínica dental en San Salvador y una barbería en Soyapango.
 */
class DemoSeeder extends Seeder
{
    protected const TZ = 'America/El_Salvador';

    protected const FIRST_NAMES = [
        'María José', 'José Luis', 'Ana Gabriela', 'Carlos Alberto', 'Karla Patricia', 'Juan Carlos', 'Rosa Elena',
        'Mario Ernesto', 'Fátima Alejandra', 'Luis Fernando', 'Claudia Marisol', 'Francisco Javier', 'Evelyn Yamileth',
        'Jorge Antonio', 'Daniela Beatriz', 'Óscar Armando', 'Sofía Valeria', 'Ricardo Ernesto', 'Wendy Carolina',
        'Edwin Alexander', 'Gloria Estela', 'Rafael Antonio', 'Jennifer Lissette', 'Kevin Josué', 'Andrea Michelle',
        'Roberto Carlos', 'Silvia Margarita', 'Héctor Manuel', 'Tatiana Lisbeth', 'Douglas Mauricio', 'Brenda Xiomara',
        'Nelson Enrique', 'Verónica Abigail', 'César Augusto', 'Marlene Guadalupe', 'Diego Alejandro', 'Ingrid Roxana',
    ];

    protected const LAST_NAMES = [
        'Hernández', 'Martínez', 'López', 'González', 'Rodríguez', 'Pérez', 'Ramírez', 'Flores', 'Rivas', 'Cruz',
        'Mejía', 'Portillo', 'Menjívar', 'Ayala', 'Alvarado', 'Romero', 'Guardado', 'Orellana', 'Chávez', 'Quintanilla',
        'Aguilar', 'Henríquez', 'Escobar', 'Bonilla', 'Argueta', 'Molina', 'Castillo', 'Sorto', 'Lemus', 'Campos',
    ];

    public function run(): void
    {
        mt_srand(503);

        DB::transaction(function () {
            $this->dentalClinic();
            $this->barbershop();
            $this->restaurant();
            $this->hostel();
            $this->courts();
            $this->pupuseria();
            $this->demoClient();
        });
    }

    protected function dentalClinic(): void
    {
        $business = Business::updateOrCreate(['slug' => 'sonrisa-plena'], [
            'name' => 'Clínica Dental Sonrisa Plena',
            'type' => BusinessType::Dental,
            'brand_color' => '#0E7490',
            'phone' => '+50322637410',
            'email' => 'citas@sonrisaplena.test',
            'address' => 'Col. Escalón, 79 Av. Norte y Calle La Mascota #512',
            'municipality' => 'San Salvador Centro',
            'department' => 'San Salvador',
            'timezone' => self::TZ,
            'plan_id' => Plan::where('slug', 'clinica')->value('id'),
            'trial_ends_at' => now()->subMonths(3),
            'onboarded_at' => now()->subMonths(3),
            'settings' => [
                'slot_interval' => 15,
                'min_notice_minutes' => 120,
                'reminder_2h_enabled' => true,
                'booking_message' => 'Le pedimos llegar 10 minutos antes. Si es su primera visita, traiga su DUI.',
            ],
        ]);
        $business->forceFill(['created_at' => now()->subMonths(3)])->save();

        if ($business->appointments()->withoutGlobalScopes()->exists()) {
            return;
        }

        $this->user($business, 'Dra. Carolina Menjívar', 'duena@sonrisaplena.test', UserRole::Owner);
        $this->user($business, 'Karla Rivas', 'recepcion@sonrisaplena.test', UserRole::Receptionist);
        $drHernandez = $this->user($business, 'Dr. José Alfredo Hernández', 'jhernandez@sonrisaplena.test', UserRole::Professional);

        $services = $this->services($business, [
            ['Consulta y diagnóstico', 30, 25, 0, 'Evaluación completa y plan de tratamiento.'],
            ['Limpieza dental', 45, 35, 10, 'Profilaxis con ultrasonido y pulido.'],
            ['Resina (calza)', 60, 45, 10, null],
            ['Extracción simple', 45, 40, 15, null],
            ['Control de ortodoncia', 30, 30, 0, 'Ajuste mensual de brackets.'],
            ['Blanqueamiento', 90, 120, 15, 'Blanqueamiento en consultorio.'],
        ]);

        $split = fn () => [[8, 0, 12, 0], [14, 0, 18, 0]];
        $staff = [
            $this->staff($business, 'Dra. Carolina Menjívar', 'Odontología general', '#0E7490', 0, null, [0, 1, 2, 3], $split, [6 => [[8, 0, 12, 0]]]),
            $this->staff($business, 'Dr. José Alfredo Hernández', 'Ortodoncia', '#7C3AED', 1, $drHernandez->id, [4, 0], $split, [6 => [[8, 0, 12, 0]]]),
            $this->staff($business, 'Dra. Gabriela Portillo', 'Endodoncia', '#DB2777', 2, null, [0, 1, 2, 3, 5], $split, []),
        ];

        // Vacaciones de la Dra. Portillo y un feriado.
        TimeOff::create([
            'business_id' => $business->id, 'staff_id' => $staff[2]->id, 'reason' => TimeOffReason::Vacation,
            'starts_at' => CarbonImmutable::now(self::TZ)->addDays(9)->startOfDay(),
            'ends_at' => CarbonImmutable::now(self::TZ)->addDays(12)->endOfDay(),
            'note' => 'Congreso de endodoncia',
        ]);

        $customers = $this->customers($business, 70);

        WhatsappAccount::create([
            'business_id' => $business->id,
            'waba_id' => '100000000000501',
            'phone_number_id' => '100000000000001',
            'display_phone' => '+503 2263 7410',
            'access_token' => 'token-de-demostracion',
            'status' => WhatsappAccount::STATUS_CONNECTED,
            'verified_at' => now()->subMonths(2),
        ]);

        $this->appointments($business, $staff, $services, $customers, daysBack: 75, daysAhead: 14, fill: 0.55, remindersSince: 45);

        app(SubscriptionService::class)->recordPayment($business, $business->plan, 59, PaymentMethod::Transfer->value, 1, 'BAC-883120');
        $business->payments()->withoutGlobalScopes()->update(['created_at' => now()->subDays(12)]);
    }

    /** Cliente con cuenta y DUI para probar «Mis citas» (cliente@correo.test / password). */
    protected function demoClient(): void
    {
        $account = ClientAccount::firstOrCreate(['email' => 'cliente@correo.test'], [
            'name' => 'Andrea Michelle Campos', 'phone' => '+50371234567', 'dui' => '01234567-8', 'password' => 'password',
        ]);
        $account->isVerified() || $account->markVerified();

        $clinic = Business::where('slug', 'sonrisa-plena')->first();

        if ($clinic) {
            Customer::withoutGlobalScopes()->updateOrCreate(
                ['business_id' => $clinic->id, 'phone' => $account->phone],
                ['client_account_id' => $account->id, 'name' => $account->name, 'email' => $account->email, 'whatsapp_consent_at' => now()],
            );
        }
    }

    protected function barbershop(): void
    {
        $business = Business::updateOrCreate(['slug' => 'el-corte-fino'], [
            'name' => 'Barbería El Corte Fino',
            'type' => BusinessType::Barbershop,
            'brand_color' => '#B45309',
            'phone' => '+50377841209',
            'email' => 'elcortefino@correo.test',
            'address' => 'Bulevar del Ejército, frente a Unicentro, local 14',
            'municipality' => 'San Salvador Este (Soyapango)',
            'department' => 'San Salvador',
            'timezone' => self::TZ,
            'plan_id' => Plan::where('slug', 'pro')->value('id'),
            'trial_ends_at' => now()->addDays(9),
            'onboarded_at' => now()->subDays(5),
            'settings' => ['slot_interval' => 15, 'min_notice_minutes' => 30, 'reminder_2h_enabled' => true],
        ]);
        $business->forceFill(['created_at' => now()->subDays(5)])->save();

        if ($business->appointments()->withoutGlobalScopes()->exists()) {
            return;
        }

        $this->user($business, 'Kevin Martínez', 'kevin@elcortefino.test', UserRole::Owner);

        $services = $this->services($business, [
            ['Corte de cabello', 30, 7, 0, null],
            ['Corte + barba', 45, 10, 0, null],
            ['Arreglo de barba', 20, 5, 0, null],
            ['Corte de niño', 30, 5, 0, 'Menores de 12 años.'],
            ['Diseño y cejas', 15, 3, 0, null],
        ]);

        $long = fn () => [[9, 0, 19, 0]];
        $staff = [
            $this->staff($business, 'Kevin Martínez', 'Fades y diseños', '#B45309', 0, null, [0, 1, 2, 3, 4], $long, [6 => [[9, 0, 19, 0]], 0 => [[9, 0, 13, 0]]]),
            $this->staff($business, 'Luis Ayala', 'Cortes clásicos', '#15803D', 1, null, [0, 1, 2, 3, 4], $long, [6 => [[9, 0, 19, 0]]]),
            $this->staff($business, 'Óscar Flores', 'Barba y afeitado', '#1D4ED8', 2, null, [0, 1, 2, 3, 4], $long, [6 => [[9, 0, 19, 0]], 0 => [[9, 0, 13, 0]]]),
        ];

        $customers = $this->customers($business, 45);

        $this->appointments($business, $staff, $services, $customers, daysBack: 5, daysAhead: 7, fill: 0.5, remindersSince: 0);
    }

    // ---- Otros rubros: restaurante, hostal, canchas y pupusería ----

    protected function verticalBusiness(string $slug, array $attrs, string $plan, string $owner, string $email): ?Business
    {
        $business = Business::updateOrCreate(['slug' => $slug], $attrs + [
            'timezone' => self::TZ,
            'plan_id' => Plan::where('slug', $plan)->value('id'),
            'trial_ends_at' => now()->addDays(12),
            'onboarded_at' => now()->subDays(2),
        ]);

        if (Staff::withoutGlobalScopes()->where('business_id', $business->id)->exists() || Product::withoutGlobalScopes()->where('business_id', $business->id)->exists()) {
            return null; // ya estaba sembrado
        }

        $this->user($business, $owner, $email, UserRole::Owner);

        return $business;
    }

    /** @param  array<int, array{0:string,1:?int}>  $resources */
    protected function resources(Business $business, array $resources, array $serviceIds, array $days, string $from, string $to): array
    {
        $colors = ['#0E7490', '#7C3AED', '#DB2777', '#EA580C', '#16A34A', '#2563EB'];

        return collect($resources)->map(function ($r, $i) use ($business, $serviceIds, $days, $from, $to, $colors) {
            $staff = Staff::create(['business_id' => $business->id, 'name' => $r[0], 'capacity' => $r[1], 'color' => $colors[$i % 6], 'sort_order' => $i, 'schedule_mode' => Staff::MODE_CUSTOM]);
            $staff->services()->sync($serviceIds);
            foreach ($days as $d) {
                WorkingHour::create(['business_id' => $business->id, 'staff_id' => $staff->id, 'day_of_week' => $d, 'starts_at' => $from, 'ends_at' => $to]);
            }

            return $staff;
        })->all();
    }

    protected function restaurant(): void
    {
        $b = $this->verticalBusiness('la-terraza', [
            'name' => 'Restaurante La Terraza', 'type' => BusinessType::Restaurant, 'brand_color' => '#9A3412',
            'phone' => '+50322608811', 'address' => 'Paseo General Escalón #4512', 'municipality' => 'San Salvador Centro', 'department' => 'San Salvador',
            'settings' => ['min_notice_minutes' => 60, 'slot_interval' => 30, 'max_party_size' => 12, 'orders_enabled' => true,
                'orders_open' => '11:00', 'orders_close' => '21:00', 'orders_prep_minutes' => 30, 'orders_per_slot' => 4,
                'booking_message' => 'Para grupos de más de 12 personas, escríbanos por WhatsApp.'],
        ], 'restaurante', 'Gabriela Sosa', 'gabriela@laterraza.test');

        if (! $b) {
            return;
        }

        $svc = Service::create(['business_id' => $b->id, 'name' => 'Reserva de mesa', 'duration_minutes' => 90, 'buffer_minutes' => 15, 'price' => 0]);
        $tables = [];
        foreach ([[2, 4], [4, 6], [6, 2], [10, 1]] as [$seats, $qty]) {
            for ($i = 0; $i < $qty; $i++) {
                $tables[] = ['Mesa '.(count($tables) + 1).($seats >= 6 ? ' (terraza)' : ''), $seats];
            }
        }
        $staff = $this->resources($b, $tables, [$svc->id], [0, 2, 3, 4, 5, 6], '12:00', '22:00');

        foreach ([['Lomo en salsa de chimichurri', 'Platos fuertes', 14.5], ['Pollo encebollado', 'Platos fuertes', 9.75], ['Mariscada', 'Platos fuertes', 16],
            ['Ensalada César', 'Entradas', 6.5], ['Yuca frita con chicharrón', 'Entradas', 5.25], ['Limonada con hierbabuena', 'Bebidas', 2.5], ['Café de altura', 'Bebidas', 1.75]] as $i => [$n, $c, $p]) {
            Product::create(['business_id' => $b->id, 'name' => $n, 'category' => $c, 'price' => $p, 'sort_order' => $i]);
        }

        $customers = $this->customers($b, 20);
        $this->seedBookings($b, $svc, $customers, fn ($k) => [[2, 4, 3, 6, 8][$k % 5]]);
    }

    protected function hostel(): void
    {
        $b = $this->verticalBusiness('brisas-del-mar', [
            'name' => 'Hostal Brisas del Mar', 'type' => BusinessType::Hostel, 'brand_color' => '#0369A1',
            'phone' => '+50324891133', 'address' => 'Playa El Tunco, calle principal', 'municipality' => 'La Libertad Sur (Tamanique)', 'department' => 'La Libertad',
            'settings' => ['checkin_time' => '14:00', 'checkout_time' => '11:00', 'max_nights' => 14],
        ], 'hospedaje', 'Roberto Alas', 'roberto@brisasdelmar.test');

        if (! $b) {
            return;
        }

        $double = Service::create(['business_id' => $b->id, 'name' => 'Habitación doble con vista al mar', 'description' => 'Cama queen, aire acondicionado y balcón.', 'price' => 55]);
        $family = Service::create(['business_id' => $b->id, 'name' => 'Habitación familiar', 'description' => 'Dos camas dobles, hasta 4 personas.', 'price' => 85, 'sort_order' => 1]);
        $dorm = Service::create(['business_id' => $b->id, 'name' => 'Cama en dormitorio compartido', 'price' => 15, 'sort_order' => 2]);
        $this->resources($b, [['Doble 1', 2], ['Doble 2', 2], ['Doble 3', 2]], [$double->id], [], '00:00', '00:00');
        $this->resources($b, [['Familiar 1', 4], ['Familiar 2', 4]], [$family->id], [], '00:00', '00:00');
        $this->resources($b, [['Dormitorio cama 1', 1], ['Dormitorio cama 2', 1], ['Dormitorio cama 3', 1], ['Dormitorio cama 4', 1]], [$dorm->id], [], '00:00', '00:00');

        $customers = $this->customers($b, 10);
        $book = app(BookStay::class);
        $today = now(self::TZ)->toImmutable();
        foreach ([[1, 3, $double, 2], [2, 5, $family, 4], [3, 4, $double, 2], [5, 7, $dorm, 1], [6, 9, $double, 2]] as $k => [$in, $out, $type, $g]) {
            try {
                $book->handle($b, $type, $today->addDays($in)->toDateString(), $today->addDays($out)->toDateString(), $g, $customers[$k],
                    $k % 2 ? AppointmentSource::PublicPage : AppointmentSource::Panel);
            } catch (\Throwable) {
            }
        }
    }

    protected function courts(): void
    {
        $b = $this->verticalBusiness('canchas-el-golazo', [
            'name' => 'Canchas El Golazo', 'type' => BusinessType::SportsCourt, 'brand_color' => '#15803D',
            'phone' => '+50378120044', 'address' => 'Carretera al Puerto de La Libertad km 10', 'municipality' => 'Santa Tecla', 'department' => 'La Libertad',
            'settings' => ['min_notice_minutes' => 60, 'slot_interval' => 60],
        ], 'espacios', 'Mario Henríquez', 'mario@elgolazo.test');

        if (! $b) {
            return;
        }

        $one = Service::create(['business_id' => $b->id, 'name' => '1 hora', 'duration_minutes' => 60, 'price' => 25]);
        $two = Service::create(['business_id' => $b->id, 'name' => '2 horas', 'duration_minutes' => 120, 'price' => 45, 'sort_order' => 1]);
        $this->resources($b, [['Cancha 1 (fútbol 5)', 10], ['Cancha 2 (fútbol 5)', 10], ['Cancha 3 (fútbol 7)', 14]], [$one->id, $two->id], [0, 1, 2, 3, 4, 5, 6], '07:00', '23:00');

        $customers = $this->customers($b, 12);
        $this->seedBookings($b, $one, $customers, fn () => [null], ['18:00', '19:00', '20:00', '21:00']);
    }

    protected function pupuseria(): void
    {
        $b = $this->verticalBusiness('pupuseria-la-esquina', [
            'name' => 'Pupusería La Esquina', 'type' => BusinessType::TakeAway, 'brand_color' => '#B91C1C',
            'phone' => '+50371559020', 'address' => 'Colonia Miramonte, frente al parque', 'municipality' => 'San Salvador Centro', 'department' => 'San Salvador',
            'settings' => ['orders_open' => '16:00', 'orders_close' => '21:30', 'orders_days' => [0, 1, 2, 3, 4, 5, 6], 'orders_prep_minutes' => 20, 'orders_per_slot' => 5],
        ], 'pedidos', 'Doña Marta Rivas', 'marta@laesquina.test');

        if (! $b) {
            return;
        }

        $products = collect([['Pupusa revuelta', 'Pupusas', 0.75], ['Pupusa de queso', 'Pupusas', 0.75], ['Pupusa de queso con loroco', 'Pupusas', 0.85],
            ['Pupusa de frijol con queso', 'Pupusas', 0.75], ['Pupusa de chicharrón', 'Pupusas', 0.85], ['Pupusa de arroz (revuelta)', 'Pupusas de arroz', 0.85],
            ['Horchata', 'Bebidas', 1.25], ['Chocolate caliente', 'Bebidas', 1.25], ['Curtido extra', 'Extras', 0.50]])
            ->map(fn ($p, $i) => Product::create(['business_id' => $b->id, 'name' => $p[0], 'category' => $p[1], 'price' => $p[2], 'sort_order' => $i]));

        $customers = $this->customers($b, 10);
        $place = app(PlaceOrder::class);
        $today = now(self::TZ)->toImmutable();
        foreach ([1, 1, 2, 3] as $k => $days) {
            try {
                $order = $place->handle($b, $customers[$k], [$products[0]->id => 4 + $k, $products[6]->id => 2], $today->addDays($days)->setTime(18, 0)->addMinutes(15 * $k), null, byBusiness: $k % 2 === 1);
                if ($k === 3) {
                    PlaceOrder::transition($order, OrderStatus::Ready);
                }
            } catch (\Throwable) {
            }
        }
    }

    /** Reservas de los próximos días (la mitad por confirmar). */
    protected function seedBookings(Business $business, Service $service, array $customers, callable $party, array $times = ['13:00', '19:00', '20:00']): void
    {
        $book = app(BookAppointment::class);
        $today = now(self::TZ)->toImmutable();
        $k = 0;
        foreach ([1, 2, 3, 5] as $d) {
            foreach ($times as $t) {
                if ($k >= count($customers)) {
                    return;
                }
                try {
                    $book->handle($business, $service, null, CarbonImmutable::parse($today->addDays($d)->toDateString().' '.$t, self::TZ), [],
                        $k % 2 ? AppointmentSource::PublicPage : AppointmentSource::Panel, null, null, $customers[$k], false, $party($k)[0], []);
                } catch (\Throwable) {
                }
                $k++;
            }
        }
    }

    // ------------------------------------------------------------------

    protected function user(Business $business, string $name, string $email, UserRole $role): User
    {
        return User::updateOrCreate(['email' => $email], [
            'business_id' => $business->id,
            'name' => $name,
            'password' => 'password',
            'role' => $role,
            'email_verified_at' => now(),
        ]);
    }

    /** @return array<int, Service> */
    protected function services(Business $business, array $rows): array
    {
        return collect($rows)->values()->map(fn ($r, $i) => Service::create([
            'business_id' => $business->id,
            'name' => $r[0],
            'duration_minutes' => $r[1],
            'price' => $r[2],
            'buffer_minutes' => $r[3],
            'description' => $r[4],
            'sort_order' => $i,
        ]))->all();
    }

    /**
     * @param  array<int, int>  $serviceIdx  índices de servicios que atiende
     * @param  callable(): array  $weekdayBlocks  bloques L-V [h1, m1, h2, m2]
     * @param  array<int, array>  $extraDays  día => bloques
     */
    protected function staff(Business $business, string $name, string $specialty, string $color, int $order, ?int $userId, array $serviceIdx, callable $weekdayBlocks, array $extraDays): Staff
    {
        $staff = Staff::create([
            'business_id' => $business->id,
            'schedule_mode' => Staff::MODE_CUSTOM,
            'user_id' => $userId,
            'name' => $name,
            'specialty' => $specialty,
            'color' => $color,
            'sort_order' => $order,
        ]);

        $services = Service::withoutGlobalScopes()->where('business_id', $business->id)->orderBy('sort_order')->get();
        $staff->services()->sync($services->values()->filter(fn ($s, $i) => in_array($i, $serviceIdx, true))->pluck('id'));

        $days = [1 => $weekdayBlocks(), 2 => $weekdayBlocks(), 3 => $weekdayBlocks(), 4 => $weekdayBlocks(), 5 => $weekdayBlocks()] + $extraDays;

        foreach ($days as $day => $blocks) {
            foreach ($blocks as [$h1, $m1, $h2, $m2]) {
                WorkingHour::create([
                    'business_id' => $business->id,
                    'staff_id' => $staff->id,
                    'day_of_week' => $day,
                    'starts_at' => sprintf('%02d:%02d', $h1, $m1),
                    'ends_at' => sprintf('%02d:%02d', $h2, $m2),
                ]);
            }
        }

        return $staff->load('services', 'workingHours');
    }

    /** @return array<int, Customer> */
    protected function customers(Business $business, int $count): array
    {
        $used = [];
        $customers = [];

        for ($i = 0; $i < $count; $i++) {
            do {
                $phone = '+503'.(mt_rand(0, 3) === 0 ? '6' : '7').str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
            } while (isset($used[$phone]));
            $used[$phone] = true;

            $name = self::FIRST_NAMES[array_rand(self::FIRST_NAMES)].' '.self::LAST_NAMES[array_rand(self::LAST_NAMES)].' '.self::LAST_NAMES[array_rand(self::LAST_NAMES)];

            $customers[] = Customer::create([
                'business_id' => $business->id,
                'name' => $name,
                'phone' => $phone,
                'email' => mt_rand(0, 2) === 0 ? Str::slug(Str::before($name, ' ')).mt_rand(10, 99).'@correo.test' : null,
                'whatsapp_consent_at' => mt_rand(0, 9) < 9 ? now()->subDays(mt_rand(1, 90)) : null,
            ]);
        }

        return $customers;
    }

    /**
     * Genera un historial realista sin choques: recorre los bloques laborales de
     * cada profesional y va llenando huecos. Las citas antiguas (sin recordatorio)
     * tienen más inasistencias que las recientes (con recordatorio por WhatsApp).
     */
    protected function appointments(Business $business, array $staff, array $services, array $customers, int $daysBack, int $daysAhead, float $fill, int $remindersSince): void
    {
        $today = CarbonImmutable::now(self::TZ)->startOfDay();
        $cost = (float) config('whatsapp.cost_per_message');
        $period = now(self::TZ)->format('Y-m');
        $sentThisMonth = 0;

        for ($d = -$daysBack; $d <= $daysAhead; $d++) {
            $day = $today->addDays($d);

            foreach ($staff as $member) {
                $offered = $member->services->values();

                if ($offered->isEmpty()) {
                    continue;
                }

                foreach ($member->workingHours->where('day_of_week', $day->dayOfWeek) as $block) {
                    $cursor = $day->setTimeFromTimeString($block->starts_at);
                    $end = $day->setTimeFromTimeString($block->ends_at);

                    while ($cursor->lessThan($end)) {
                        $service = $offered[mt_rand(0, $offered->count() - 1)];
                        $finish = $cursor->addMinutes($service->duration_minutes);

                        if ($finish->greaterThan($end)) {
                            break;
                        }

                        // Más ocupación en días cercanos al presente.
                        $chance = $d > 0 ? $fill * max(0.25, 1 - $d / ($daysAhead + 3)) : $fill;

                        if (mt_rand() / mt_getrandmax() > $chance) {
                            $cursor = $cursor->addMinutes(15 * mt_rand(1, 3));

                            continue;
                        }

                        $customer = $customers[array_rand($customers)];
                        $isPast = $finish->isPast();
                        $withReminder = $customer->whatsapp_consent_at !== null && $d >= -$remindersSince && $business->whatsappAccount()->withoutGlobalScopes()->exists();
                        [$status, $confirmedVia] = $this->statusFor($isPast, $withReminder, $d);
                        // «whatsapp» = el cliente respondió «Sí asistiré»; la cita la confirmó el negocio.
                        $acknowledged = $confirmedVia === 'whatsapp';

                        $createdAt = $cursor->subDays(mt_rand(1, 10))->setTime(mt_rand(7, 20), mt_rand(0, 59));
                        if ($createdAt->isFuture()) {
                            $createdAt = now()->subHours(mt_rand(1, 12))->toImmutable();
                        }

                        $appointment = Appointment::create([
                            'business_id' => $business->id,
                            'customer_id' => $customer->id,
                            'staff_id' => $member->id,
                            'service_id' => $service->id,
                            'starts_at' => $cursor,
                            'ends_at' => $finish,
                            'blocked_until' => $finish->addMinutes($service->buffer_minutes),
                            'status' => $status,
                            'source' => $status === AppointmentStatus::Pending || mt_rand(0, 9) < 6 ? AppointmentSource::PublicPage : AppointmentSource::Panel,
                            'price' => $service->price,
                            'confirmed_at' => $status === AppointmentStatus::Pending ? null : $createdAt->addHours(mt_rand(1, 6)),
                            'confirmed_via' => $status === AppointmentStatus::Pending ? null : 'panel',
                            'attendance_ack_at' => $acknowledged ? $cursor->subHours(mt_rand(14, 23)) : null,
                            'cancelled_at' => $status === AppointmentStatus::Cancelled ? $cursor->subHours(mt_rand(5, 20)) : null,
                            'cancelled_via' => $status === AppointmentStatus::Cancelled ? ($withReminder ? 'whatsapp' : 'panel') : null,
                            'reminder_24h_sent_at' => $withReminder && $d <= 1 ? $cursor->subDay() : null,
                        ]);
                        $appointment->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

                        if ($status === AppointmentStatus::NoShow) {
                            $customer->increment('no_show_count');
                        }

                        if ($withReminder) {
                            $sentThisMonth += $this->messageLogs($business, $appointment, $createdAt, $cursor, $confirmedVia, $status, $cost, $period);
                        }

                        $cursor = $finish->addMinutes($service->buffer_minutes);
                    }
                }
            }
        }

        if ($sentThisMonth > 0) {
            MessageUsage::create(['business_id' => $business->id, 'period' => $period, 'sent' => $sentThisMonth]);
        }

        // Clientes que faltaron 3 veces o más quedan bloqueados para reservar en línea (como en la vida real).
        Customer::withoutGlobalScopes()->where('business_id', $business->id)->whereNull('client_account_id')->where('no_show_count', '>=', 3)
            ->update(['blocked_at' => now(), 'block_reason' => 'No asistió 3 veces sin avisar']);
    }

    /** @return array{0: AppointmentStatus, 1: ?string} */
    protected function statusFor(bool $isPast, bool $withReminder, int $d): array
    {
        $r = mt_rand(1, 100);

        if ($isPast) {
            // Sin recordatorio ~18 % de inasistencia; con recordatorio ~5 %.
            $noShow = $withReminder ? 5 : 18;
            $cancel = $withReminder ? 9 : 4;

            if ($r <= $noShow) {
                return [AppointmentStatus::NoShow, null];
            }

            if ($r <= $noShow + $cancel) {
                return [AppointmentStatus::Cancelled, null];
            }

            return [AppointmentStatus::Completed, $withReminder && mt_rand(1, 100) <= 78 ? 'whatsapp' : null];
        }

        if ($d <= 1 && $withReminder && $r <= 65) {
            return [AppointmentStatus::Confirmed, 'whatsapp'];
        }

        if ($r <= 6) {
            return [AppointmentStatus::Cancelled, null];
        }

        // Unas pocas solicitudes nuevas esperan que el negocio las confirme; el resto ya está confirmado.
        return $r >= 93 ? [AppointmentStatus::Pending, null] : [AppointmentStatus::Confirmed, 'panel'];
    }

    protected function messageLogs(Business $business, Appointment $a, CarbonImmutable $createdAt, CarbonImmutable $start, ?string $confirmedVia, AppointmentStatus $status, float $cost, string $period): int
    {
        $sentThisMonth = 0;
        $rows = [[MessageTemplate::BookingConfirmation, $createdAt]];

        if ($start->subDay()->isPast()) {
            $rows[] = [MessageTemplate::Reminder24h, $start->subDay()];
        }

        foreach ($rows as [$template, $at]) {
            $log = MessageLog::create([
                'business_id' => $business->id,
                'appointment_id' => $a->id,
                'customer_id' => $a->customer_id,
                'template' => $template,
                'to' => $a->customer->phone,
                'status' => [MessageStatus::Read, MessageStatus::Read, MessageStatus::Delivered, MessageStatus::Sent][mt_rand(0, 3)],
                'provider_message_id' => 'wamid.demo.'.Str::random(20),
                'estimated_cost' => $cost,
                'attempts' => 1,
            ]);
            $log->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();

            if ($at->setTimezone(self::TZ)->format('Y-m') === $period) {
                $sentThisMonth++;
            }
        }

        if ($confirmedVia === 'whatsapp' || ($status === AppointmentStatus::Cancelled && $start->subDay()->isPast())) {
            $in = MessageLog::create([
                'business_id' => $business->id,
                'appointment_id' => $a->id,
                'customer_id' => $a->customer_id,
                'direction' => 'in',
                'template' => MessageTemplate::Inbound,
                'to' => $a->customer->phone,
                'status' => MessageStatus::Received,
                'response' => $confirmedVia === 'whatsapp' ? 'CONFIRMAR' : 'CANCELAR',
            ]);
            $in->forceFill(['created_at' => $start->subHours(20)])->saveQuietly();
        }

        return $sentThisMonth;
    }
}
