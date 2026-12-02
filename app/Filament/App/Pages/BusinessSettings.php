<?php

namespace App\Filament\App\Pages;

use App\Enums\BookingMode;
use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\WorkingHour;
use App\Rules\SalvadoranPhone;
use App\Services\ScheduleService;
use App\Support\ElSalvador;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class BusinessSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Cuenta';

    protected static ?string $navigationLabel = 'Configuración';

    protected static ?string $title = 'Configuración del negocio';

    protected static ?string $slug = 'configuracion';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.app.pages.business-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public function mount(): void
    {
        /** @var Business $business */
        $business = Filament::getTenant();

        $this->form->fill([
            ...$business->only(['name', 'slug', 'type', 'logo_path', 'brand_color', 'email', 'address', 'municipality', 'department']),
            'phone' => Phone::display($business->phone),
            'settings' => $business->allSettings(),
            'business_hours' => app(ScheduleService::class)->businessHours($business),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make()->persistTabInQueryString()->tabs([
                    Tab::make('Negocio')->icon(Heroicon::OutlinedBuildingStorefront)->schema([
                        Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('name')->label('Nombre comercial')->required()->maxLength(120),
                            Select::make('type')->label('Tipo de negocio')->options(BusinessType::groupedOptions())->required()->native(false)->searchable()
                                ->helperText(fn () => 'Define cómo reservan sus clientes. Ahora: '.Filament::getTenant()->mode()->getLabel().'.'),
                            TextInput::make('phone')->label('Teléfono / WhatsApp de contacto')->prefix('+503')->tel()->required()->rule(new SalvadoranPhone),
                            TextInput::make('email')->label('Correo de contacto')->email()->maxLength(255),
                            TextInput::make('address')->label('Dirección')->placeholder('Col. Escalón, Calle La Mascota #123')->maxLength(255)->columnSpanFull(),
                            TextInput::make('municipality')->label('Municipio / distrito')->maxLength(120),
                            Select::make('department')->label('Departamento')->options(ElSalvador::departmentOptions())->native(false)->searchable(),
                        ]),
                    ]),
                    Tab::make('Marca y enlace')->icon(Heroicon::OutlinedSwatch)->schema([
                        Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                            FileUpload::make('logo_path')->label('Logo')->image()->disk('public')->directory('logos')->maxSize(2048)
                                ->imageEditor()->helperText('PNG o JPG cuadrado, máximo 2 MB.'),
                            ColorPicker::make('brand_color')->label('Color de su marca')->required()
                                ->helperText('Se usa en su página de reservas.'),
                            TextInput::make('slug')
                                ->label('Dirección de su página de reservas')
                                ->prefix(fn () => rtrim(route('booking.show', ['slug' => 'x']), 'x'))
                                ->required()
                                ->alphaDash()
                                ->maxLength(60)
                                ->notIn(Business::reservedSlugs())
                                ->unique(table: 'businesses', column: 'slug', ignorable: fn () => Filament::getTenant())
                                ->helperText('Si la cambia, el enlace anterior dejará de funcionar.')
                                ->columnSpanFull(),
                        ]),
                    ]),
                    Tab::make('Horario del negocio')->icon(Heroicon::OutlinedClock)->schema([
                        Section::make()
                            ->description('Es el horario fijo: lo usan todos los profesionales en modo «Horario del negocio». Puede agregar dos bloques el mismo día para cerrar al almuerzo.')
                            ->schema([
                                Repeater::make('business_hours')
                                    ->hiddenLabel()
                                    ->addActionLabel('Agregar horario')
                                    ->reorderable(false)
                                    ->columns(3)
                                    ->schema([
                                        Select::make('day_of_week')->label('Día')->options(WorkingHour::DAYS)->required()->native(false),
                                        TimePicker::make('starts_at')->label('Abre')->seconds(false)->required()->native(false)->minutesStep(5),
                                        TimePicker::make('ends_at')->label('Cierra')->seconds(false)->required()->native(false)->minutesStep(5)->after('starts_at'),
                                    ]),
                            ]),
                    ]),
                    Tab::make('Reservas')->icon(Heroicon::OutlinedCalendarDays)->schema([
                        Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                            Toggle::make('settings.booking_enabled')->label('Recibir reservas en línea')->columnSpanFull(),
                            Select::make('settings.slot_interval')->label('Mostrar horarios cada')
                                ->options(collect(range(5, 60, 5))->mapWithKeys(fn ($m) => [$m => $m === 60 ? '1 hora' : "{$m} minutos"])->all())
                                ->required()->native(false),
                            Select::make('settings.min_notice_minutes')->label('Anticipación mínima para reservar')
                                ->options([0 => 'Sin mínimo', 30 => '30 minutos', 60 => '1 hora', 120 => '2 horas', 240 => '4 horas', 720 => '12 horas', 1440 => '1 día'])
                                ->required()->native(false),
                            Select::make('settings.max_days_ahead')->label('Se puede reservar hasta')
                                ->options([7 => '1 semana antes', 14 => '2 semanas antes', 30 => '1 mes antes', 60 => '2 meses antes', 90 => '3 meses antes'])
                                ->required()->native(false),
                            Select::make('settings.cancellation_notice_hours')->label('El cliente puede cancelar o reprogramar hasta')
                                ->options([1 => '1 hora antes', 2 => '2 horas antes', 4 => '4 horas antes', 12 => '12 horas antes', 24 => '24 horas antes', 48 => '48 horas antes'])
                                ->required()->native(false),
                            Select::make('settings.max_active_per_client')->label('Citas activas por cliente')
                                ->helperText('Cuántas citas futuras puede tener a la vez una misma persona (cuenta con DUI).')
                                ->options([1 => '1 cita', 2 => '2 citas', 3 => '3 citas', 5 => '5 citas', 10 => '10 citas'])
                                ->required()->native(false),
                            Select::make('settings.no_show_limit')->label('Bloquear reservas en línea tras')
                                ->helperText('Si alguien falta sin avisar estas veces, ya no puede pedir citas en línea. Usted lo desbloquea en Clientes.')
                                ->options([0 => 'Nunca bloquear', 2 => '2 inasistencias', 3 => '3 inasistencias', 4 => '4 inasistencias', 5 => '5 inasistencias'])
                                ->required()->native(false),
                            Select::make('settings.max_party_size')->label('Personas máximas por reserva en línea')
                                ->helperText('Grupos más grandes le escriben por WhatsApp.')
                                ->options(collect([4, 6, 8, 10, 12, 15, 20, 30])->mapWithKeys(fn ($n) => [$n => "{$n} personas"])->all())
                                ->visible(fn () => Filament::getTenant()->mode() === BookingMode::Tables)
                                ->required()->native(false),
                            Toggle::make('settings.join_tables')->label('Juntar mesas para grupos grandes')
                                ->helperText('Si un grupo no cabe en una mesa, se apartan varias libres a la misma hora (hasta 4).')
                                ->visible(fn () => Filament::getTenant()->mode() === BookingMode::Tables),
                            Textarea::make('settings.booking_message')->label('Mensaje en su página de reservas (opcional)')
                                ->placeholder('Le pedimos llegar 10 minutos antes de su cita.')
                                ->rows(2)->maxLength(300)->columnSpanFull(),
                        ]),
                    ]),
                    Tab::make('Hospedaje')->icon(Heroicon::OutlinedHomeModern)
                        ->visible(fn () => Filament::getTenant()->mode() === BookingMode::Stays)
                        ->schema([
                            Section::make()->columns(['default' => 1, 'md' => 3])->schema([
                                TimePicker::make('settings.checkin_time')->label('Entrada desde')->seconds(false)->native(false)->timezone(config('app.timezone'))->required(),
                                TimePicker::make('settings.checkout_time')->label('Salida hasta')->seconds(false)->native(false)->timezone(config('app.timezone'))->required(),
                                Select::make('settings.max_nights')->label('Noches máximas en línea')
                                    ->options(collect([3, 7, 14, 21, 30])->mapWithKeys(fn ($n) => [$n => "{$n} noches"])->all())->required()->native(false),
                            ]),
                        ]),
                    Tab::make('Pedidos para llevar')->icon(Heroicon::OutlinedShoppingBag)
                        ->visible(fn () => Filament::getTenant()->planAllowsOrders())
                        ->schema([
                            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                                Toggle::make('settings.orders_enabled')->label('Recibir pedidos para recoger')
                                    ->helperText('Sus clientes arman su pedido del Menú y eligen a qué hora pasan.')
                                    ->visible(fn () => Filament::getTenant()->mode() !== BookingMode::Orders)
                                    ->columnSpanFull(),
                                TimePicker::make('settings.orders_open')->label('Primer pedido a las')->seconds(false)->native(false)->timezone(config('app.timezone'))->required(),
                                TimePicker::make('settings.orders_close')->label('Último pedido a las')->seconds(false)->native(false)->timezone(config('app.timezone'))->required(),
                                CheckboxList::make('settings.orders_days')->label('Días')
                                    ->options([1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 0 => 'Dom'])->columns(7)->columnSpanFull(),
                                Select::make('settings.orders_prep_minutes')->label('Tiempo mínimo de preparación')
                                    ->options([15 => '15 minutos', 30 => '30 minutos', 45 => '45 minutos', 60 => '1 hora', 120 => '2 horas', 1440 => '1 día (pasteles, encargos)'])->required()->native(false),
                                Select::make('settings.orders_per_slot')->label('Pedidos máximos cada 15 minutos')
                                    ->helperText('Para que la cocina no se sature.')
                                    ->options(collect([1, 2, 3, 5, 8, 10, 15, 20])->mapWithKeys(fn ($n) => [$n => "{$n} pedidos"])->all())->required()->native(false),
                            ]),
                        ]),
                    Tab::make('Anticipos')->icon(Heroicon::OutlinedBanknotes)->schema([
                        Section::make()
                            ->visible(fn () => ! Filament::getTenant()->canTakeDeposits())
                            ->schema([
                                Text::make('Cobrar anticipo no está incluido en su plan. Pídale a Escobar Net que lo active o cambie a un plan que lo incluya.'),
                            ]),
                        Section::make()
                            ->visible(fn () => Filament::getTenant()->canTakeDeposits())
                            ->description('El cliente paga con SU enlace de pago o SU cuenta bancaria (el dinero llega directo a usted) y escribe el número de comprobante. Usted verifica y confirma la reserva.')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                Toggle::make('settings.deposit_required')->label('Pedir anticipo en las reservas en línea')->live()->columnSpanFull(),
                                Select::make('settings.deposit_percent')->label('Anticipo (porcentaje del precio)')
                                    ->helperText('Si un servicio tiene anticipo fijo, se usa ese monto.')
                                    ->options([10 => '10 %', 20 => '20 %', 25 => '25 %', 30 => '30 %', 50 => '50 %', 100 => '100 % (pago completo)'])
                                    ->visible(fn ($get) => $get('settings.deposit_required'))->native(false),
                                TextInput::make('settings.deposit_link')->label('Enlace de pago (Wompi, N1co, banco…)')->url()->maxLength(255)
                                    ->placeholder('https://…')->visible(fn ($get) => $get('settings.deposit_required')),
                                Textarea::make('settings.deposit_instructions')->label('Instrucciones para transferencia (opcional)')->rows(3)->maxLength(400)
                                    ->placeholder("Banco Agrícola · Cuenta de ahorro 0000-000000-0\nA nombre de: Su negocio S.A. de C.V.")
                                    ->visible(fn ($get) => $get('settings.deposit_required'))->columnSpanFull(),
                            ]),
                    ]),
                    Tab::make('Recordatorios')->icon(Heroicon::OutlinedBellAlert)->schema([
                        Section::make()->schema([
                            Toggle::make('reminder_24h_info')->label('Recordatorio 24 horas antes, con botones «Sí asistiré» y «Cancelar»')
                                ->default(true)->disabled()->dehydrated(false)
                                ->helperText('Siempre activo: es el que más reduce las inasistencias.'),
                            Toggle::make('settings.reminder_2h_enabled')->label('Recordatorio 2 horas antes'),
                        ]),
                    ]),
                ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        /** @var Business $business */
        $business = Filament::getTenant();
        $oldSlug = $business->slug;

        $settings = $data['settings'] ?? [];
        foreach (['slot_interval', 'min_notice_minutes', 'max_days_ahead', 'cancellation_notice_hours', 'max_active_per_client', 'no_show_limit',
            'max_party_size', 'max_nights', 'orders_prep_minutes', 'orders_per_slot', 'deposit_percent'] as $int) {
            if (array_key_exists($int, $settings)) {
                $settings[$int] = (int) $settings[$int];
            }
        }
        foreach (['orders_enabled', 'deposit_required', 'join_tables'] as $bool) {
            if (array_key_exists($bool, $settings)) {
                $settings[$bool] = (bool) $settings[$bool];
            }
        }
        foreach (['checkin_time', 'checkout_time', 'orders_open', 'orders_close'] as $time) {
            if (! empty($settings[$time])) {
                $settings[$time] = substr((string) $settings[$time], 0, 5);
            }
        }
        if (array_key_exists('orders_days', $settings)) {
            $settings['orders_days'] = array_values(array_map('intval', (array) $settings['orders_days']));
        }
        $settings['booking_enabled'] = (bool) ($settings['booking_enabled'] ?? true);
        $settings['reminder_2h_enabled'] = (bool) ($settings['reminder_2h_enabled'] ?? true);

        $business->fill([
            ...collect($data)->only(['name', 'slug', 'type', 'logo_path', 'brand_color', 'email', 'address', 'municipality', 'department'])->all(),
            'phone' => Phone::normalize($data['phone']),
            'settings' => array_merge($business->settings ?? [], $settings),
        ])->save();

        try {
            app(ScheduleService::class)->setBusinessHours($business->fresh(), $data['business_hours'] ?? []);
        } catch (\InvalidArgumentException $e) {
            Notification::make()->danger()->title('Revise el horario del negocio')->body($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title('Cambios guardados')->send();

        if ($oldSlug !== $business->slug) {
            // El slug también es la dirección del panel.
            $this->redirect(static::getUrl(tenant: $business));
        }
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')->label('Guardar cambios')->submit('save')->keyBindings(['mod+s']),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Ver mi página de reservas')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn () => Filament::getTenant()->publicUrl(), shouldOpenInNewTab: true),
        ];
    }
}
