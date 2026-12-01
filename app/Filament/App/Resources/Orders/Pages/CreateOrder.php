<?php

namespace App\Filament\App\Resources\Orders\Pages;

use App\Actions\PlaceOrder;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Filament\App\Resources\Appointments\Support\SlotOptions;
use App\Filament\App\Resources\Orders\OrderResource;
use App\Models\Customer;
use App\Models\Product;
use App\Rules\SalvadoranPhone;
use App\Services\OrderService;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** El negocio anota un pedido que le hicieron por teléfono o en persona (queda confirmado). */
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Anotar pedido';

    protected static bool $canCreateAnother = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('1. ¿Para quién?')->schema([
                Select::make('customer_id')->label('Cliente')->searchable()->required()
                    ->getSearchResultsUsing(fn (string $search) => Customer::query()->where('name', 'ilike', "%{$search}%")->limit(20)->get()
                        ->mapWithKeys(fn (Customer $c) => [$c->id => "{$c->name} · {$c->formattedPhone()}"]))
                    ->getOptionLabelUsing(fn ($value) => Customer::find($value)?->name)
                    ->createOptionForm([
                        TextInput::make('name')->label('Nombre')->required(),
                        TextInput::make('phone')->label('WhatsApp')->prefix('+503')->required()->rule(new SalvadoranPhone),
                    ])
                    ->createOptionUsing(fn (array $data) => Customer::firstOrCreate(
                        ['business_id' => Filament::getTenant()->getKey(), 'phone' => Phone::normalize($data['phone'])],
                        ['name' => $data['name'], 'whatsapp_consent_at' => now()],
                    )->id),
            ]),
            Section::make('2. ¿Qué pidió?')->schema([
                Repeater::make('items')->hiddenLabel()->minItems(1)->defaultItems(1)->addActionLabel('Agregar producto')
                    ->columns(['default' => 3])
                    ->schema([
                        Select::make('product_id')->label('Producto')->required()->columnSpan(2)->native(false)->searchable()
                            ->options(fn () => Product::where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn ($p) => [$p->id => $p->name.' · $'.number_format((float) $p->price, 2)])),
                        TextInput::make('quantity')->label('Cantidad')->numeric()->minValue(1)->maxValue(PlaceOrder::MAX_QTY)->default(1)->required(),
                    ]),
            ]),
            Section::make('3. ¿Cuándo lo recoge?')->columns(['default' => 1, 'md' => 2])->schema([
                DatePicker::make('date')->label('Día')->native(false)->required()->live()
                    ->default(fn () => today(Filament::getTenant()->timezone)->toDateString()),
                Select::make('time')->label('Hora')->required()->native(false)
                    ->options(fn (Get $get) => collect($get('date') ? app(OrderService::class)->pickupSlots(Filament::getTenant(), $get('date'), false) : [])
                        ->mapWithKeys(fn ($s) => [$s['time'] => SlotOptions::label($s['start']).' (quedan '.$s['left'].')']))
                    ->noOptionsMessage('Ese día no hay horas para recoger (revise el horario de pedidos en Configuración).'),
                Textarea::make('notes')->label('Notas (opcional)')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $business = Filament::getTenant();
        $items = [];
        foreach ($data['items'] as $row) {
            $items[(int) $row['product_id']] = ($items[(int) $row['product_id']] ?? 0) + (int) $row['quantity'];
        }

        try {
            return app(PlaceOrder::class)->handle(
                $business, Customer::findOrFail($data['customer_id']), $items,
                CarbonImmutable::parse($data['date'].' '.$data['time'], $business->timezone), $data['notes'] ?? null, byBusiness: true,
            );
        } catch (SlotUnavailableException|BusinessReadOnlyException|InvalidArgumentException $e) {
            Notification::make()->danger()->title('No se pudo anotar el pedido')->body($e->getMessage())->persistent()->send();
            $this->halt();

            throw $e;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pedido anotado y confirmado.';
    }
}
