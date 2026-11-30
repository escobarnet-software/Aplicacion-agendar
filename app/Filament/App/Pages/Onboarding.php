<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\Services\ServiceResource;
use App\Models\Business;
use App\Models\Service;
use App\Models\Staff;
use App\Models\WorkingHour;
use App\Rules\SalvadoranPhone;
use App\Services\PlanLimitService;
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
                Step::make('Servicios')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->description('Lo que sus clientes pueden reservar')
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
                Step::make('Equipo y horario')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->description('Quién atiende y cuándo')
                    ->schema([
                        Repeater::make('staff')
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

                foreach ($blocks as [$day, $start, $end]) {
                    WorkingHour::create([
                        'business_id' => $business->id,
                        'staff_id' => $staff->id,
                        'day_of_week' => $day,
                        'starts_at' => $start,
                        'ends_at' => $end,
                    ]);
                }
            }
        });

        Notification::make()->success()->title('¡Listo! Su agenda está configurada.')->send();

        $this->redirect(static::getUrl(['listo' => 1]));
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
