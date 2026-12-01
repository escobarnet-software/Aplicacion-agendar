<?php

namespace App\Filament\App\Pages;

use App\Enums\BookingMode;
use App\Filament\App\Resources\Services\ServiceResource;
use App\Models\Business;
use App\Models\Product;
use App\Models\Service;
use App\Models\Staff;
use App\Rules\SalvadoranPhone;
use App\Services\PlanLimitService;
use App\Services\ScheduleService;
use App\Support\ElSalvador;
use App\Support\Phone;
use App\Support\ServiceSuggestions;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Asistente de configuración inicial en 4 pasos.
 * Al terminar muestra el enlace y el QR de la página de reservas.
 */
class Onboarding extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'configuracion-inicial';

    protected static ?string $title = 'Configuremos su agenda';

    protected string $view = 'filament.app.pages.onboarding';

    public ?array $data = [];

    public bool $completed = false;

    public static function canAccess(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public function mount(): void
    {
        /** @var Business $business */
        $business = Filament::getTenant();
        $this->completed = $business->onboarded_at !== null && request()->boolean('listo');

        $owner = auth()->user();

        $this->form->fill([
            'name' => $business->name,
            'phone' => Phone::display($business->phone),
            'address' => $business->address,
            'municipality' => $business->municipality,
            'department' => $business->department ?? 'San Salvador',
            'brand_color' => $business->brand_color,
            'logo_path' => $business->logo_path,
            'services' => ServiceSuggestions::for($business->type),
            'tables' => ServiceSuggestions::tables(),
            'reservation_minutes' => 90,
            'spaces' => ServiceSuggestions::spaces($business->type),
            'rates' => ServiceSuggestions::rates($business->type),
            'room_types' => ServiceSuggestions::roomTypes($business->type),
            'products' => ServiceSuggestions::products($business->type),
            'sunday' => in_array($business->mode(), [BookingMode::Tables, BookingMode::Orders, BookingMode::Spaces], true),
            'sunday_start' => '10:00',
            'sunday_end' => '18:00',
            'staff' => [['name' => $owner->name, 'specialty' => null, 'color' => '#2563EB']],
            'days' => [1, 2, 3, 4, 5],
            'start' => '08:00',
            'end' => '17:00',
            'has_lunch' => true,
            'lunch_start' => '12:00',
            'lunch_end' => '13:00',
            'saturday' => true,
            'saturday_start' => '08:00',
            'saturday_end' => '12:00',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $maxStaff = app(PlanLimitService::class)->staffLimit(Filament::getTenant());

        return $schema->statePath('data')->components([
            Wizard::make([
                Step::make('Su negocio')
                    ->icon(Heroicon::OutlinedBuildingStorefront)
                    ->description('Así lo verán sus clientes')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('name')->label('Nombre comercial')->required()->maxLength(120),
                        TextInput::make('phone')->label('WhatsApp de contacto')->prefix('+503')->tel()->required()->rule(new SalvadoranPhone),
                        TextInput::make('address')->label('Dirección')->maxLength(255)->columnSpanFull(),
                        TextInput::make('municipality')->label('Municipio / distrito')->maxLength(120),
                        Select::make('department')->label('Departamento')->options(ElSalvador::departmentOptions())->native(false)->searchable(),
                        FileUpload::make('logo_path')->label('Logo (opcional)')->image()->disk('public')->directory('logos')->maxSize(2048),
                        ColorPicker::make('brand_color')->label('Color de su marca')->required(),
                    ]),
                Step::make('Mesas')
                    ->icon(Heroicon::OutlinedUsers)
                    ->description('Cuántas mesas y de cuántas sillas')
                    ->visible(fn () => $this->mode() === BookingMode::Tables)
                    ->schema([
                        Text::make('Para cada reserva el sistema aparta la mesa más pequeña donde quepan todos.'),
                        Repeater::make('tables')->hiddenLabel()->minItems(1)->addActionLabel('Agregar mesas de otro tamaño')
                            ->columns(['default' => 2])
                            ->schema([
                                TextInput::make('seats')->label('Sillas por mesa')->numeric()->minValue(1)->maxValue(40)->required(),
                                TextInput::make('quantity')->label('Cuántas mesas así')->numeric()->minValue(1)->maxValue(100)->required(),
                            ]),
                        Select::make('reservation_minutes')->label('¿Cuánto tiempo se aparta cada mesa?')
                            ->options([60 => '1 hora', 90 => '1 hora y media', 120 => '2 horas', 150 => '2 horas y media', 180 => '3 horas'])->required()->native(false),
                    ]),
                Step::make('Espacios y tarifas')
                    ->icon(Heroicon::OutlinedSquare3Stack3d)
                    ->description('Qué se alquila y a qué precio')
                    ->visible(fn () => $this->mode() === BookingMode::Spaces)
                    ->schema([
                        Repeater::make('spaces')->label('Espacios')->minItems(1)->addActionLabel('Agregar espacio')->columns(['default' => 2])
                            ->schema([
                                TextInput::make('name')->label('Nombre')->required()->maxLength(120),
                                TextInput::make('capacity')->label('Capacidad (personas)')->numeric()->minValue(1),
                            ]),
                        Repeater::make('rates')->label('Tarifas')->minItems(1)->addActionLabel('Agregar tarifa')->columns(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('name')->label('Nombre')->required()->maxLength(120),
                                Select::make('duration_minutes')->label('Tiempo')->options(ServiceResource::durationOptions())->required()->native(false),
                                TextInput::make('price')->label('Precio')->prefix('$')->numeric()->minValue(0)->required(),
                            ]),
                    ]),
                Step::make('Habitaciones')
                    ->icon(Heroicon::OutlinedHomeModern)
                    ->description('Tipos, precio por noche y cuántas tiene')
                    ->visible(fn () => $this->mode() === BookingMode::Stays)
                    ->schema([
                        Repeater::make('room_types')->hiddenLabel()->minItems(1)->addActionLabel('Agregar tipo de habitación')->columns(['default' => 2, 'md' => 4])
                            ->schema([
                                TextInput::make('name')->label('Tipo')->required()->maxLength(120)->columnSpan(['default' => 2, 'md' => 1]),
                                TextInput::make('price')->label('Precio por noche')->prefix('$')->numeric()->minValue(0)->required(),
                                TextInput::make('guests')->label('Huéspedes máx.')->numeric()->minValue(1)->required(),
                                TextInput::make('quantity')->label('Cuántas tiene')->numeric()->minValue(1)->maxValue(200)->required(),
                            ]),
                        Text::make('Entrada desde las 3:00 p. m. y salida hasta las 12:00 m. Puede cambiarlo en Configuración → Hospedaje.'),
                    ]),
                Step::make('Menú')
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->description('Lo que sus clientes pueden pedir')
                    ->visible(fn () => $this->mode() === BookingMode::Orders)
                    ->schema([
                        Text::make('Le dejamos ejemplos. Cambie nombres y precios; puede agregar fotos después en «Menú».'),
                        Repeater::make('products')->hiddenLabel()->minItems(1)->addActionLabel('Agregar producto')->columns(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('name')->label('Producto')->required()->maxLength(120),
                                TextInput::make('category')->label('Categoría')->maxLength(60),
                                TextInput::make('price')->label('Precio')->prefix('$')->numeric()->minValue(0)->required(),
                            ]),
                    ]),
                Step::make('Servicios')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->description('Lo que sus clientes pueden reservar')
                    ->visible(fn () => $this->mode() === BookingMode::Appointments)
                    ->schema([
                        Text::make('Le dejamos algunos de ejemplo según su rubro. Cambie nombres, duración y precios, o bórrelos.'),
                        Repeater::make('services')
                            ->hiddenLabel()
                            ->minItems(1)
                            ->addActionLabel('Agregar servicio')
                            ->columns(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('name')->label('Servicio')->required()->maxLength(120),
                                Select::make('duration_minutes')->label('Duración')->options(ServiceResource::durationOptions())->required()->native(false),
                                TextInput::make('price')->label('Precio')->prefix('$')->numeric()->minValue(0)->required(),
                            ]),
                    ]),
                Step::make($this->mode() === BookingMode::Appointments ? 'Equipo y horario' : 'Horario')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->description(fn () => match ($this->mode()) {
                        BookingMode::Appointments => 'Quién atiende y cuándo',
                        BookingMode::Orders => 'Cuándo reciben pedidos',
                        default => 'Cuándo se puede reservar',
                    })
                    ->visible(fn () => $this->mode() !== BookingMode::Stays)
                    ->schema([
                        Repeater::make('staff')
                            ->visible(fn () => $this->mode() === BookingMode::Appointments)
                            ->label('Profesionales')
                            ->minItems(1)
                            ->maxItems($maxStaff)
                            ->helperText("Su plan permite hasta {$maxStaff}.")
                            ->addActionLabel('Agregar profesional')
                            ->columns(['default' => 1, 'md' => 3])
                            ->schema([
                                TextInput::make('name')->label('Nombre')->required()->maxLength(120),
                                TextInput::make('specialty')->label('Especialidad (opcional)')->maxLength(120),
                                ColorPicker::make('color')->label('Color en la agenda')->required(),
                            ]),
                        CheckboxList::make('days')->label('Días de atención (lunes a viernes)')
                            ->options([1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie'])
                            ->columns(5)->required(),
                        Grid::make(['default' => 2])->schema([
                            TimePicker::make('start')->label('Abre')->seconds(false)->required()->native(false)->minutesStep(15),
                            TimePicker::make('end')->label('Cierra')->seconds(false)->required()->native(false)->minutesStep(15)->after('start'),
                        ]),
                        Toggle::make('has_lunch')->label('Cierra a la hora de almuerzo')->live(),
                        Grid::make(['default' => 2])->visible(fn (Get $get) => $get('has_lunch'))->schema([
                            TimePicker::make('lunch_start')->label('Almuerzo desde')->seconds(false)->native(false)->minutesStep(15),
                            TimePicker::make('lunch_end')->label('Hasta')->seconds(false)->native(false)->minutesStep(15),
                        ]),
                        Toggle::make('saturday')->label('Atiende los sábados')->live(),
                        Grid::make(['default' => 2])->visible(fn (Get $get) => $get('saturday'))->schema([
                            TimePicker::make('saturday_start')->label('Sábado desde')->seconds(false)->native(false)->minutesStep(15),
                            TimePicker::make('saturday_end')->label('Hasta')->seconds(false)->native(false)->minutesStep(15),
                        ]),
                        Toggle::make('sunday')->label('Atiende los domingos')->live(),
                        Grid::make(['default' => 2])->visible(fn (Get $get) => $get('sunday'))->schema([
                            TimePicker::make('sunday_start')->label('Domingo desde')->seconds(false)->native(false)->minutesStep(15),
                            TimePicker::make('sunday_end')->label('Hasta')->seconds(false)->native(false)->minutesStep(15),
                        ]),
                        Text::make('Después puede dar a cada profesional su propio horario desde «Profesionales».'),
                    ]),
                Step::make('WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->description('Recordatorios automáticos')
                    ->schema([
                        Text::make(new HtmlString(
                            '<p class="text-sm text-gray-700 dark:text-gray-300">Para enviar confirmaciones y recordatorios desde <strong>su propio número</strong>, conéctelo con WhatsApp Cloud API de Meta. '
                            .'Toma unos 15 minutos y le guiamos paso a paso.</p>'
                            .'<p class="mt-2 text-sm text-gray-500">Puede terminar ahora y conectarlo después desde <strong>Cuenta → WhatsApp</strong>. Mientras tanto, su agenda y su página de reservas funcionan normalmente.</p>'
                        )),
                    ]),
            ])
                ->submitAction(new HtmlString(Blade::render(
                    '<x-filament::button type="submit" size="lg" icon="heroicon-m-rocket-launch">Terminar y ver mi enlace</x-filament::button>'
                ))),
        ]);
    }

    public function finish(): void
    {
        $data = $this->form->getState();
        /** @var Business $business */
        $business = Filament::getTenant();

        DB::transaction(function () use ($data, $business) {
            $business->fill([
                'name' => $data['name'],
                'phone' => Phone::normalize($data['phone']),
                'address' => $data['address'] ?? null,
                'municipality' => $data['municipality'] ?? null,
                'department' => $data['department'] ?? null,
                'brand_color' => $data['brand_color'],
                'logo_path' => $data['logo_path'] ?? null,
                'onboarded_at' => now(),
            ])->save();

            if ($this->mode() !== BookingMode::Appointments) {
                $this->createForMode($business, $data);

                return;
            }

            $serviceIds = [];
            foreach (array_values($data['services']) as $i => $row) {
                $serviceIds[] = Service::create([
                    'business_id' => $business->id,
                    'name' => $row['name'],
                    'duration_minutes' => (int) $row['duration_minutes'],
                    'price' => $row['price'],
                    'sort_order' => $i,
                ])->id;
            }

            $blocks = $this->buildBlocks($data);

            foreach (array_values($data['staff']) as $i => $row) {
                $staff = Staff::create([
                    'business_id' => $business->id,
                    'name' => $row['name'],
                    'specialty' => $row['specialty'] ?? null,
                    'color' => $row['color'],
                    'sort_order' => $i,
                ]);

                $staff->services()->sync($serviceIds);

            }

            app(ScheduleService::class)->setBusinessHours(
                $business,
                array_map(fn ($b) => ['day_of_week' => $b[0], 'starts_at' => $b[1], 'ends_at' => $b[2]], $blocks),
            );
        });

        Notification::make()->success()->title('¡Listo! Su agenda está configurada.')->send();

        $this->redirect(static::getUrl(['listo' => 1]));
    }

    public function mode(): BookingMode
    {
        return Filament::getTenant()->mode();
    }

    /** Crea mesas, espacios, habitaciones o menú según el rubro. */
    protected function createForMode(Business $business, array $data): void
    {
        $limit = app(PlanLimitService::class)->staffLimit($business);
        $resources = [];  // [name, capacity, serviceKey]
        $services = [];   // key => attrs

        switch ($this->mode()) {
            case BookingMode::Tables:
                $services['mesa'] = ['name' => 'Reserva de mesa', 'duration_minutes' => (int) $data['reservation_minutes'], 'buffer_minutes' => 15, 'price' => 0];
                $n = 0;
                foreach (collect($data['tables'])->sortBy('seats') as $row) {
                    for ($i = 0; $i < (int) $row['quantity']; $i++) {
                        $resources[] = ['Mesa '.(++$n), (int) $row['seats'], ['mesa']];
                    }
                }
                break;
            case BookingMode::Spaces:
                foreach (array_values($data['rates']) as $i => $row) {
                    $services['t'.$i] = ['name' => $row['name'], 'duration_minutes' => (int) $row['duration_minutes'], 'price' => $row['price']];
                }
                foreach ($data['spaces'] as $row) {
                    $resources[] = [$row['name'], $row['capacity'] ? (int) $row['capacity'] : null, array_keys($services)];
                }
                break;
            case BookingMode::Stays:
                foreach (array_values($data['room_types']) as $i => $row) {
                    $services['h'.$i] = ['name' => $row['name'], 'duration_minutes' => 1440, 'price' => $row['price'], 'price_unit' => 'noche'];
                    for ($r = 1; $r <= (int) $row['quantity']; $r++) {
                        $resources[] = [$row['name'].' '.$r, (int) $row['guests'], ['h'.$i]];
                    }
                }
                break;
            case BookingMode::Orders:
                foreach (array_values($data['products']) as $i => $row) {
                    Product::create(['business_id' => $business->id, 'name' => $row['name'], 'category' => $row['category'] ?: null, 'price' => $row['price'], 'sort_order' => $i]);
                }
                $business->forceFill(['settings' => array_merge($business->settings ?? [], [
                    'orders_open' => $data['start'], 'orders_close' => $data['end'],
                    'orders_days' => array_values(array_unique(array_merge(array_map('intval', $data['days']), ! empty($data['saturday']) ? [6] : [], ! empty($data['sunday']) ? [0] : []))),
                ])])->save();

                return;
            default:
                return;
        }

        if (count($resources) > $limit) {
            throw ValidationException::withMessages([
                'data.tables' => 'Su plan permite hasta '.$limit.' '.mb_strtolower($this->mode()->resourceLabel(true)).'. Agregó '.count($resources).'. Puede pedir más a Escobar Net.',
            ]);
        }

        $ids = [];
        $i = 0;
        foreach ($services as $key => $attrs) {
            $ids[$key] = Service::create(['business_id' => $business->id, 'sort_order' => $i++] + $attrs)->id;
        }

        $colors = ['#2563EB', '#0E7490', '#7C3AED', '#DB2777', '#EA580C', '#16A34A'];
        foreach ($resources as $n => [$name, $capacity, $keys]) {
            $staff = Staff::create(['business_id' => $business->id, 'name' => $name, 'capacity' => $capacity, 'color' => $colors[$n % count($colors)], 'sort_order' => $n]);
            $staff->services()->sync(array_map(fn ($k) => $ids[$k], $keys));
        }

        if ($this->mode() !== BookingMode::Stays) {
            app(ScheduleService::class)->setBusinessHours(
                $business,
                array_map(fn ($b) => ['day_of_week' => $b[0], 'starts_at' => $b[1], 'ends_at' => $b[2]], $this->buildBlocks($data)),
            );
        }
    }

    /** @return array<int, array{0:int,1:string,2:string}> */
    protected function buildBlocks(array $data): array
    {
        $blocks = [];
        $weekday = [];

        if (! empty($data['has_lunch']) && $data['lunch_start'] && $data['lunch_end'] && $data['lunch_start'] > $data['start'] && $data['lunch_end'] < $data['end']) {
            $weekday = [[$data['start'], $data['lunch_start']], [$data['lunch_end'], $data['end']]];
        } else {
            $weekday = [[$data['start'], $data['end']]];
        }

        foreach ($data['days'] as $day) {
            foreach ($weekday as [$s, $e]) {
                $blocks[] = [(int) $day, $s, $e];
            }
        }

        if (! empty($data['saturday']) && $data['saturday_start'] && $data['saturday_end'] > $data['saturday_start']) {
            $blocks[] = [6, $data['saturday_start'], $data['saturday_end']];
        }

        if (! empty($data['sunday']) && ($data['sunday_start'] ?? null) && ($data['sunday_end'] ?? '') > $data['sunday_start']) {
            $blocks[] = [0, $data['sunday_start'], $data['sunday_end']];
        }

        return $blocks;
    }

    public function skip(): void
    {
        Filament::getTenant()->forceFill(['onboarded_at' => now()])->save();
        $this->redirect(Dashboard::getUrl());
    }

    public function getQrSvg(): string
    {
        return (string) QrCode::format('svg')
            ->size(220)->margin(1)->errorCorrection('M')
            ->generate(Filament::getTenant()->publicUrl());
    }
}
