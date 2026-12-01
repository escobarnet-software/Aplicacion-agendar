<?php

namespace App\Filament\App\Resources\Appointments\Pages;

use App\Actions\BookAppointment;
use App\Actions\BookStay;
use App\Enums\AppointmentSource;
use App\Enums\BookingMode;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Filament\App\Pages\Agenda;
use App\Filament\App\Resources\Appointments\AppointmentResource;
use App\Filament\App\Resources\Appointments\Support\SlotOptions;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use App\Rules\SalvadoranPhone;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class CreateAppointment extends CreateRecord
{
    protected static string $resource = AppointmentResource::class;

    protected static ?string $title = 'Nueva cita';

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        parent::mount();

        // Prellenado desde la agenda: ?fecha=2026-12-01&hora=09:30&profesional=3
        $user = auth()->user();
        $staffId = $user->isProfessional() ? $user->staffProfile?->id : (request()->integer('profesional') ?: null);
        $hora = request()->query('hora');
        $hora = is_string($hora) && preg_match('/^\d{2}:\d{2}$/', $hora) ? $hora : null;
        $fecha = request()->query('fecha');
        $fecha = is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null;

        $this->form->fill([
            'date' => $fecha ?? today(Filament::getTenant()->timezone)->toDateString(),
            'checkin' => $fecha ?? today(Filament::getTenant()->timezone)->toDateString(),
            'checkout' => CarbonImmutable::parse($fecha ?? today(Filament::getTenant()->timezone)->toDateString())->addDay()->toDateString(),
            'guests' => 2,
            'staff_id' => $staffId,
            'mode' => 'libre',
            'preferred_time' => $hora,
            'manual_time' => $hora,
        ]);
    }

    /** Vuelve a elegir la hora que se tocó en la agenda si sigue libre con el nuevo servicio/profesional/día. */
    protected static function refreshSlot(Get $get, Set $set): void
    {
        $options = SlotOptions::for((int) $get('service_id') ?: null, (int) $get('staff_id') ?: null, $get('date'), null, (int) $get('party_size') ?: null);
        $preferred = $get('preferred_time');
        $match = $preferred ? collect(array_keys($options))->first(fn ($k) => str_starts_with($k, $preferred.'|')) : null;
        $set('slot', $match);
    }

    /** Próximo día (hasta 30) con horarios libres para el servicio elegido. */
    protected static function nextFreeDay(Get $get): ?string
    {
        if (! $get('service_id') || ! $get('date')) {
            return null;
        }

        $day = CarbonImmutable::parse($get('date'));

        for ($i = 1; $i <= 30; $i++) {
            $candidate = $day->addDays($i)->toDateString();
            if (SlotOptions::for((int) $get('service_id'), (int) $get('staff_id') ?: null, $candidate, null, (int) $get('party_size') ?: null) !== []) {
                return $candidate;
            }
        }

        return null;
    }

    public function form(Schema $schema): Schema
    {
        $isProfessional = auth()->user()->isProfessional();
        $fmtDay = fn (?string $d) => $d ? CarbonImmutable::parse($d)->locale('es')->translatedFormat('l j \\d\\e F') : '';

        return $schema->components([
            Section::make('1. ¿Para quién es la cita?')->schema([
                Select::make('customer_id')
                    ->label('Cliente')
                    ->placeholder('Escriba el nombre o el teléfono')
                    ->helperText('¿Es nuevo? Toque el botón + para registrarlo en un momento.')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Customer::query()
                        ->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")
                            ->when(preg_replace('/\D/', '', $search) !== '', fn ($q) => $q->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')))
                        ->limit(20)
                        ->get()
                        ->mapWithKeys(fn (Customer $c) => [$c->id => "{$c->name} · {$c->formattedPhone()}".($c->blocked_at ? ' · BLOQUEADO' : '')]))
                    ->getOptionLabelUsing(fn ($value) => ($c = Customer::find($value)) ? "{$c->name} · {$c->formattedPhone()}" : null)
                    ->createOptionForm([
                        TextInput::make('name')->label('Nombre completo')->required()->maxLength(120),
                        TextInput::make('phone')->label('WhatsApp')->prefix('+503')->placeholder('7000-1234')->tel()->required()->rule(new SalvadoranPhone),
                        Toggle::make('consent')->label('Autoriza recordatorios por WhatsApp')->default(true),
                    ])
                    ->createOptionUsing(function (array $data): int {
                        $customer = Customer::firstOrNew([
                            'business_id' => Filament::getTenant()->getKey(),
                            'phone' => Phone::normalize($data['phone']),
                        ]);
                        $customer->name = $data['name'];
                        if ($data['consent'] ?? false) {
                            $customer->whatsapp_consent_at ??= now();
                        }
                        $customer->save();

                        return $customer->id;
                    })
                    ->createOptionModalHeading('Nuevo cliente')
                    ->required()
                    ->validationMessages(['required' => 'Elija el cliente (o regístrelo con el botón +).']),
            ]),
            Section::make(fn () => match (Filament::getTenant()->mode()) {
                BookingMode::Tables => '2. ¿Cuántas personas?',
                BookingMode::Spaces => '2. ¿Qué tarifa y qué espacio?',
                default => '2. ¿Qué servicio y con quién?',
            })->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('party_size')
                    ->label('Personas')
                    ->numeric()->minValue(1)->maxValue(500)
                    ->visible(fn () => Filament::getTenant()->mode() === BookingMode::Tables)
                    ->required(fn () => Filament::getTenant()->mode() === BookingMode::Tables)
                    ->helperText('Se aparta la mesa más pequeña donde quepan todos.')
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Get $get, Set $set) => static::refreshSlot($get, $set)),
                Select::make('service_id')
                    ->label(fn () => Filament::getTenant()->mode()->offeringLabel())
                    ->default(fn () => Filament::getTenant()->mode() === BookingMode::Tables ? Service::where('is_active', true)->orderBy('sort_order')->value('id') : null)
                    ->options(fn () => Service::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id'))
                    ->required()
                    ->validationMessages(['required' => 'Elija el servicio.'])
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        // Si el profesional elegido no da este servicio, se quita.
                        $staffId = (int) $get('staff_id');
                        if ($staffId && ! Service::find($get('service_id'))?->staff()->where('staff.id', $staffId)->exists() && ! auth()->user()->isProfessional()) {
                            $set('staff_id', null);
                        }
                        static::refreshSlot($get, $set);
                    })
                    ->native(false),
                Select::make('staff_id')
                    ->label(fn () => Filament::getTenant()->mode()->resourceLabel())
                    ->placeholder(fn () => Filament::getTenant()->mode() === BookingMode::Tables ? 'La mejor mesa disponible' : 'Cualquiera disponible')
                    ->options(fn (Get $get) => $get('service_id')
                        ? Service::find($get('service_id'))?->staff()->where('staff.is_active', true)->pluck('staff.name', 'staff.id')
                        : Staff::where('is_active', true)->pluck('name', 'id'))
                    ->disabled($isProfessional)
                    ->dehydrated()
                    ->helperText($isProfessional ? 'La cita queda en su agenda.' : null)
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => static::refreshSlot($get, $set))
                    ->native(false),
            ]),
            Section::make('3. ¿Qué fechas?')->columnSpanFull()->columns(['default' => 1, 'md' => 3])
                ->visible(fn () => Filament::getTenant()->mode() === BookingMode::Stays)
                ->schema([
                    DatePicker::make('checkin')->label('Entrada')->native(false)->displayFormat('D d/m/Y')->required()->default(fn () => today(Filament::getTenant()->timezone)->toDateString()),
                    DatePicker::make('checkout')->label('Salida')->native(false)->displayFormat('D d/m/Y')->required()->after('checkin')
                        ->default(fn () => today(Filament::getTenant()->timezone)->addDay()->toDateString())
                        ->validationMessages(['after' => 'La salida debe ser después de la entrada.']),
                    TextInput::make('guests')->label('Huéspedes')->numeric()->minValue(1)->default(2)->required(),
                    Textarea::make('stay_notes')->label('Notas (opcional)')->rows(2)->columnSpanFull(),
                ]),
            Section::make('3. ¿Cuándo?')->columnSpanFull()->columns(['default' => 1, 'md' => 3])
                ->visible(fn () => Filament::getTenant()->mode() !== BookingMode::Stays)
                ->schema([
                    DatePicker::make('date')
                        ->label('Día')
                        ->required()
                        ->native(false)
                        ->displayFormat('D d/m/Y')
                        ->minDate(today(Filament::getTenant()->timezone))
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => static::refreshSlot($get, $set)),
                    ToggleButtons::make('mode')
                        ->label('Tipo de hora')
                        ->options(['libre' => 'Horarios libres', 'manual' => 'Otra hora'])
                        ->icons(['libre' => 'heroicon-m-sparkles', 'manual' => 'heroicon-m-pencil-square'])
                        ->helperText('«Otra hora» sirve para atender fuera del horario normal. Igual se evita que choque con otra cita.')
                        ->inline()
                        ->grouped()
                        ->default('libre')
                        ->live(),
                    Select::make('slot')
                        ->label('Hora')
                        ->visible(fn (Get $get) => $get('mode') !== 'manual')
                        ->options(fn (Get $get) => SlotOptions::for((int) $get('service_id') ?: null, (int) $get('staff_id') ?: null, $get('date'), null, (int) $get('party_size') ?: null))
                        ->placeholder(fn (Get $get) => $get('service_id') ? 'Elija una hora' : 'Primero elija el servicio (paso 2)')
                        ->disabled(fn (Get $get) => ! $get('service_id'))
                        ->noOptionsMessage('Ese día no quedan horarios libres')
                        ->helperText(function (Get $get) use ($fmtDay) {
                            if (! $get('service_id')) {
                                return 'Aparecen las horas libres cuando elija el servicio.';
                            }
                            if (SlotOptions::for((int) $get('service_id'), (int) $get('staff_id') ?: null, $get('date'), null, (int) $get('party_size') ?: null) !== []) {
                                return 'Solo se muestran horas dentro del horario del profesional y sin choques.';
                            }
                            $next = static::nextFreeDay($get);

                            return 'Ese día ya no hay horarios libres'.($next ? '. El próximo día con espacio es el '.$fmtDay($next).' (botón de arriba)' : '').'. También puede usar «Otra hora».';
                        })
                        ->hintAction(
                            Action::make('nextDay')
                                ->label(fn (Get $get) => ($n = static::nextFreeDay($get)) ? 'Ir al '.CarbonImmutable::parse($n)->format('d/m') : 'Sin días libres')
                                ->icon('heroicon-m-arrow-right')
                                ->visible(fn (Get $get) => $get('service_id') && SlotOptions::for((int) $get('service_id'), (int) $get('staff_id') ?: null, $get('date'), null, (int) $get('party_size') ?: null) === [] && static::nextFreeDay($get))
                                ->action(function (Get $get, Set $set) {
                                    $set('date', static::nextFreeDay($get));
                                    static::refreshSlot($get, $set);
                                })
                        )
                        ->required(fn (Get $get) => $get('mode') !== 'manual')
                        ->validationMessages(['required' => 'Elija una hora libre o cambie a «Otra hora».'])
                        ->native(false),
                    TimePicker::make('manual_time')
                        ->label('Hora')
                        ->visible(fn (Get $get) => $get('mode') === 'manual')
                        ->seconds(false)
                        // Hora de reloj del negocio, sin convertir a otra zona horaria.
                        ->timezone(config('app.timezone'))
                        ->native(false)
                        ->displayFormat('g:i A')
                        ->minutesStep(5)
                        ->required(fn (Get $get) => $get('mode') === 'manual')
                        ->validationMessages(['required' => 'Escriba la hora de la cita.'])
                        ->helperText(fn (Get $get) => $get('staff_id') ? null : 'Con «Otra hora» elija también el profesional (paso 2).'),
                    Hidden::make('preferred_time'),
                    Textarea::make('notes')->label('Notas (opcional)')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $business = Filament::getTenant();
        $service = Service::findOrFail($data['service_id']);
        $customer = Customer::findOrFail($data['customer_id']);

        if ($business->mode() === BookingMode::Stays) {
            try {
                return app(BookStay::class)->handle(
                    $business, $service, $data['checkin'], $data['checkout'], (int) $data['guests'], $customer,
                    AppointmentSource::Panel, $data['stay_notes'] ?? null, auth()->user(),
                    ! empty($data['staff_id']) ? Staff::findOrFail($data['staff_id']) : null,
                );
            } catch (SlotUnavailableException|BusinessReadOnlyException $e) {
                $this->fail($e->getMessage());
            }
        }
        $manual = ($data['mode'] ?? 'libre') === 'manual';

        if ($manual) {
            $staff = ! empty($data['staff_id']) ? Staff::findOrFail($data['staff_id']) : null;
            $time = substr((string) $data['manual_time'], 0, 5);

            if (! $staff) {
                $this->fail('Con «Otra hora» elija el profesional que atenderá.');
            }
        } else {
            [$time, $staffId] = explode('|', $data['slot']);
            $staff = Staff::findOrFail($staffId);
        }

        $start = CarbonImmutable::parse("{$data['date']} {$time}", $business->timezone);

        if ($start->lessThan(now()->subMinutes(30))) {
            $this->fail('Esa hora ya pasó. Elija una hora futura.');
        }

        try {
            return app(BookAppointment::class)->handle(
                business: $business,
                service: $service,
                staff: $staff,
                start: $start,
                customerData: [],
                source: AppointmentSource::Panel,
                notes: $data['notes'] ?? null,
                createdBy: auth()->user(),
                customer: $customer,
                outsideHours: $manual,
                partySize: ! empty($data['party_size']) ? (int) $data['party_size'] : null,
            );
        } catch (SlotUnavailableException|BusinessReadOnlyException $e) {
            $this->fail($e->getMessage());
        }
    }

    /** Muestra el motivo en palabras simples y detiene el guardado sin perder lo escrito. */
    protected function fail(string $message): never
    {
        Notification::make()->danger()->title('No se pudo crear la cita')->body($message)->persistent()->send();
        $this->halt();

        throw new \LogicException('halt');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Crear cita');
    }

    public function getBreadcrumb(): string
    {
        return 'Nueva';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return Filament::getTenant()->mode()->bookingLabel().' creada y confirmada. Si el cliente autorizó WhatsApp, le llegará el aviso.';
    }

    protected function getRedirectUrl(): string
    {
        return Agenda::getUrl();
    }
}
