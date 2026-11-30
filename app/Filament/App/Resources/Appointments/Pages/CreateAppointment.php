<?php

namespace App\Filament\App\Resources\Appointments\Pages;

use App\Actions\BookAppointment;
use App\Enums\AppointmentSource;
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
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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

        $this->form->fill([
            'date' => request()->query('fecha', today(Filament::getTenant()->timezone)->toDateString()),
            'staff_id' => $staffId,
            'slot' => ($hora = request()->query('hora')) && $staffId && preg_match('/^\d{2}:\d{2}$/', $hora) ? "{$hora}|{$staffId}" : null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $isProfessional = auth()->user()->isProfessional();

        return $schema->components([
            Section::make('¿Para quién?')->schema([
                Select::make('customer_id')
                    ->label('Cliente')
                    ->placeholder('Busque por nombre o teléfono')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Customer::query()
                        ->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")
                            ->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%'))
                        ->limit(20)
                        ->get()
                        ->mapWithKeys(fn (Customer $c) => [$c->id => "{$c->name} · {$c->formattedPhone()}"]))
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
                    ->required(),
            ]),
            Section::make('¿Qué y cuándo?')->columns(['default' => 1, 'md' => 2])->schema([
                Select::make('service_id')
                    ->label('Servicio')
                    ->options(fn () => Service::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id'))
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('slot', null))
                    ->native(false),
                Select::make('staff_id')
                    ->label('Profesional')
                    ->placeholder('Cualquiera disponible')
                    ->options(fn (Get $get) => $get('service_id')
                        ? Service::find($get('service_id'))?->staff()->where('staff.is_active', true)->pluck('staff.name', 'staff.id')
                        : Staff::where('is_active', true)->pluck('name', 'id'))
                    ->disabled($isProfessional)
                    ->dehydrated()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('slot', null))
                    ->native(false),
                DatePicker::make('date')
                    ->label('Fecha')
                    ->required()
                    ->native(false)
                    ->displayFormat('D d/m/Y')
                    ->minDate(today(Filament::getTenant()->timezone))
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('slot', null)),
                Select::make('slot')
                    ->label('Hora disponible')
                    ->options(fn (Get $get) => SlotOptions::for((int) $get('service_id') ?: null, (int) $get('staff_id') ?: null, $get('date')))
                    ->default(fn (Get $get) => null)
                    ->placeholder(fn (Get $get) => $get('service_id') ? 'Elija una hora' : 'Primero elija el servicio')
                    ->noOptionsMessage('No hay horarios libres ese día')
                    ->helperText('Solo se muestran horarios dentro del horario del profesional y sin choques.')
                    ->required()
                    ->native(false),
                Textarea::make('notes')->label('Notas (opcional)')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        [$time, $staffId] = explode('|', $data['slot']);
        $business = Filament::getTenant();
        $start = CarbonImmutable::parse("{$data['date']} {$time}", $business->timezone);

        try {
            return app(BookAppointment::class)->handle(
                business: $business,
                service: Service::findOrFail($data['service_id']),
                staff: Staff::findOrFail($staffId),
                start: $start,
                customerData: [],
                source: AppointmentSource::Panel,
                notes: $data['notes'] ?? null,
                createdBy: auth()->user(),
                customer: Customer::findOrFail($data['customer_id']),
            );
        } catch (SlotUnavailableException|BusinessReadOnlyException $e) {
            Notification::make()->danger()->title('No se pudo crear la cita')->body($e->getMessage())->send();
            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Cita creada. Si el cliente autorizó WhatsApp, le llegará la confirmación.';
    }

    protected function getRedirectUrl(): string
    {
        return Agenda::getUrl();
    }
}
