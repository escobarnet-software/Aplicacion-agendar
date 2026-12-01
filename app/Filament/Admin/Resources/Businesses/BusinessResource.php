<?php

namespace App\Filament\Admin\Resources\Businesses;

use App\Enums\BusinessType;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionState;
use App\Filament\Admin\Resources\Businesses\Pages\ListBusinesses;
use App\Filament\Admin\Resources\Businesses\Pages\ViewBusiness;
use App\Models\Business;
use App\Models\MessagePack;
use App\Models\Plan;
use App\Rules\SalvadoranPhone;
use App\Services\AuditLogger;
use App\Services\PlanLimitService;
use App\Services\SubscriptionService;
use App\Support\ElSalvador;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use STS\FilamentImpersonate\Actions\Impersonate;
use UnitEnum;

class BusinessResource extends Resource
{
    protected static ?string $model = Business::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Clientes';

    protected static ?string $modelLabel = 'negocio';

    protected static ?string $pluralModelLabel = 'negocios';

    protected static ?string $slug = 'negocios';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['plan', 'owner'])
            ->withCount(['appointments as recent_appointments_count' => fn ($q) => $q->withoutGlobalScopes()->where('created_at', '>=', now()->subDays(30))]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Negocio')->columns(['default' => 1, 'md' => 3])->schema([
                TextInput::make('name')->label('Nombre')->required()->maxLength(120),
                TextInput::make('slug')->label('Dirección (slug)')->required()->alphaDash()->unique(ignoreRecord: true)->notIn(Business::reservedSlugs()),
                Select::make('type')->label('Tipo')->options(BusinessType::groupedOptions())->required()->native(false)->searchable(),
                TextInput::make('phone')->label('Teléfono')->tel()->rule(new SalvadoranPhone)
                    ->formatStateUsing(fn ($state) => $state ? Phone::display($state) : null)->dehydrateStateUsing(fn ($state) => Phone::normalize($state)),
                TextInput::make('email')->label('Correo')->email(),
                ColorPicker::make('brand_color')->label('Color de marca')->default('#1D4ED8')->required(),
                TextInput::make('address')->label('Dirección')->columnSpan(2),
                TextInput::make('municipality')->label('Municipio'),
                Select::make('department')->label('Departamento')->options(ElSalvador::departmentOptions())->native(false),
            ]),
            Section::make('Suscripción')->columns(['default' => 1, 'md' => 3])->schema([
                Select::make('plan_id')->label('Plan')->relationship('plan', 'name')->native(false),
                TextInput::make('extra_staff')->label('Profesionales extra')->numeric()->minValue(0)->default(0),
                Toggle::make('deposits_enabled')->label('Permitir cobrar anticipo')->helperText('Aunque su plan no lo incluya.'),
                DateTimePicker::make('trial_ends_at')->label('Fin de la prueba')->native(false),
                DateTimePicker::make('current_period_ends_at')->label('Pagado hasta')->native(false),
                DateTimePicker::make('onboarded_at')->label('Configuración inicial completada')->native(false),
                TextInput::make('suspension_reason')->label('Motivo de suspensión')->disabled(),
            ]),
            Section::make('Dueño de la cuenta')->visibleOn('create')->columns(3)->schema([
                TextInput::make('owner_name')->label('Nombre')->required()->dehydrated(false),
                TextInput::make('owner_email')->label('Correo')->email()->required()->unique('users', 'email')->dehydrated(false),
                TextInput::make('owner_password')->label('Contraseña temporal')->password()->revealable()->required()->minLength(8)->dehydrated(false),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Negocio')->columns(['default' => 2, 'lg' => 4])->schema([
                TextEntry::make('type')->label('Tipo'),
                TextEntry::make('phone')->label('Teléfono')->formatStateUsing(fn ($state) => Phone::display($state)),
                TextEntry::make('owner.email')->label('Dueño')->copyable(),
                TextEntry::make('department')->label('Departamento')->placeholder('—'),
                TextEntry::make('slug')->label('Página de reservas')->url(fn (Business $r) => $r->publicUrl(), true)->color('primary'),
                TextEntry::make('created_at')->label('Registrado')->date('d/m/Y'),
                TextEntry::make('onboarded_at')->label('Configuración inicial')->placeholder('Pendiente')->date('d/m/Y'),
                TextEntry::make('whatsapp')->label('WhatsApp')->state(fn (Business $r) => $r->hasWhatsapp() ? 'Conectado' : 'Sin conectar')->badge()
                    ->color(fn (string $state) => $state === 'Conectado' ? 'success' : 'gray'),
            ]),
            Section::make('Suscripción')->columns(['default' => 2, 'lg' => 4])->schema([
                TextEntry::make('plan.name')->label('Plan'),
                TextEntry::make('state')->label('Estado')->badge()->state(fn (Business $r) => $r->subscriptionState()),
                TextEntry::make('access')->label('Acceso hasta')->state(fn (Business $r) => app(SubscriptionService::class)->accessEndsAt($r)?->format('d/m/Y')),
                TextEntry::make('extra_staff')->label('Profesionales extra'),
                TextEntry::make('monthly')->label('Total mensual')->state(fn (Business $r) => '$'.number_format(app(PlanLimitService::class)->monthlyTotal($r), 2)),
                TextEntry::make('credits')->label('Mensajes extra disponibles')->state(fn (Business $r) => number_format(app(PlanLimitService::class)->creditBalance($r))),
                TextEntry::make('messages')->label('Mensajes del mes')->state(fn (Business $r) => app(PlanLimitService::class)->messagesUsed($r).' de '.app(PlanLimitService::class)->messageLimit($r)),
                TextEntry::make('suspension_reason')->label('Motivo de suspensión')->visible(fn (Business $r) => $r->suspended_at !== null),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Negocio')->searchable()->weight('medium')
                    ->description(fn (Business $r) => $r->type?->getLabel().($r->municipality ? ' · '.$r->municipality : '')),
                TextColumn::make('owner.email')->label('Dueño')->searchable()->toggleable(),
                TextColumn::make('plan.name')->label('Plan')->badge()->color('gray'),
                TextColumn::make('state')->label('Estado')->badge()->state(fn (Business $r) => $r->subscriptionState()),
                TextColumn::make('access')->label('Acceso hasta')->state(fn (Business $r) => app(SubscriptionService::class)->accessEndsAt($r))->date('d/m/Y'),
                TextColumn::make('recent_appointments_count')->label('Citas (30 días)')->alignCenter()->sortable(),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('plan_id')->label('Plan')->relationship('plan', 'name'),
                SelectFilter::make('state')->label('Estado')
                    ->options(SubscriptionState::class)
                    ->query(function (Builder $query, array $data) {
                        if (! $data['value']) {
                            return $query;
                        }
                        $ids = Business::query()->get()->filter(fn (Business $b) => $b->subscriptionState()->value === $data['value'])->pluck('id');

                        return $query->whereIn('id', $ids);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    static::paymentAction(),
                    static::sellPackAction(),
                    static::extraStaffAction(),
                    Impersonate::make()
                        ->label('Entrar como el negocio')
                        ->impersonateRecord(fn (Business $record) => $record->owner)
                        ->redirectTo(fn (Business $record) => url('/app/'.$record->slug)),
                    static::suspendAction(),
                    static::reactivateAction(),
                ]),
            ]);
    }

    public static function paymentAction(): Action
    {
        return Action::make('payment')
            ->label('Registrar pago')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->modalHeading(fn (Business $record) => 'Registrar pago de '.$record->name)
            ->fillForm(fn (Business $record) => ['plan_id' => $record->plan_id, 'months' => 1, 'amount' => app(PlanLimitService::class)->monthlyTotal($record), 'method' => PaymentMethod::Transfer->value])
            ->schema([
                Select::make('plan_id')->label('Plan')->options(Plan::orderBy('sort_order')->pluck('name', 'id'))->required()->live()
                    ->afterStateUpdated(fn ($state, $set, $get, Business $record) => $set('amount', ((float) Plan::find($state)?->monthly_price + $record->extra_staff * (float) Plan::find($state)?->extra_staff_price) * (int) $get('months'))),
                Select::make('months')->label('Meses pagados')->options([1 => '1 mes', 2 => '2 meses', 3 => '3 meses', 6 => '6 meses', 12 => '12 meses'])->required()->live()
                    ->afterStateUpdated(fn ($state, $set, $get, Business $record) => $set('amount', ((float) Plan::find($get('plan_id'))?->monthly_price + $record->extra_staff * (float) Plan::find($get('plan_id'))?->extra_staff_price) * (int) $state)),
                TextInput::make('amount')->label('Monto recibido')->prefix('$')->numeric()->required()->minValue(0),
                Select::make('method')->label('Método')->options(PaymentMethod::class)->required(),
                TextInput::make('reference')->label('Referencia o número de comprobante')->maxLength(120),
                Textarea::make('notes')->label('Notas')->rows(2),
            ])
            ->action(function (Business $record, array $data) {
                $payment = app(SubscriptionService::class)->recordPayment(
                    $record, Plan::findOrFail($data['plan_id']), (float) $data['amount'], (string) ($data['method'] instanceof PaymentMethod ? $data['method']->value : $data['method']),
                    (int) $data['months'], $data['reference'] ?? null, $data['notes'] ?? null, auth()->user(),
                );

                Notification::make()->success()->title('Pago registrado')
                    ->body('Acceso activo hasta el '.$payment->period_end->format('d/m/Y').'.')->send();
            });
    }

    public static function sellPackAction(): Action
    {
        return Action::make('sellPack')
            ->label('Vender paquete de mensajes')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('info')
            ->schema([
                Select::make('pack_id')->label('Paquete')->required()->native(false)
                    ->options(fn () => MessagePack::where('is_active', true)->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (MessagePack $p) => [$p->id => "{$p->name}: {$p->messages} mensajes por $".number_format((float) $p->price, 2)])),
                TextInput::make('reference')->label('Referencia del pago')->maxLength(120),
            ])
            ->action(function (Business $record, array $data) {
                $credit = app(PlanLimitService::class)->addCredit($record, MessagePack::findOrFail($data['pack_id']), $data['reference'] ?? null, auth()->user());
                Notification::make()->success()->title('Paquete registrado')
                    ->body($credit->messages.' mensajes disponibles hasta el '.$credit->expires_at->format('d/m/Y').'.')->send();
            });
    }

    public static function extraStaffAction(): Action
    {
        return Action::make('extraStaff')
            ->label('Profesionales extra')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('gray')
            ->fillForm(fn (Business $record) => ['extra_staff' => $record->extra_staff])
            ->schema(fn (Business $record) => [
                TextInput::make('extra_staff')->label('Profesionales extra contratados')->numeric()->minValue(0)->maxValue(100)->required()
                    ->helperText('Cada uno cuesta $'.number_format(app(PlanLimitService::class)->extraStaffPrice($record), 2).' al mes, sumado al plan '.($record->plan?->name ?? '').'.'),
            ])
            ->action(function (Business $record, array $data) {
                $before = $record->extra_staff;
                $record->forceFill(['extra_staff' => (int) $data['extra_staff']])->save();
                app(AuditLogger::class)->log('plan.profesionales_extra', $record, ['antes' => $before, 'despues' => (int) $data['extra_staff']], $record);
                Notification::make()->success()->title('Profesionales extra actualizados')
                    ->body('Nuevo total mensual: $'.number_format(app(PlanLimitService::class)->monthlyTotal($record->fresh('plan')), 2))->send();
            });
    }

    public static function suspendAction(): Action
    {
        return Action::make('suspend')
            ->label('Suspender')
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('danger')
            ->visible(fn (Business $record) => $record->suspended_at === null)
            ->requiresConfirmation()
            ->modalDescription('El negocio quedará en solo lectura y su página de reservas se pausará. No se borra nada.')
            ->schema([TextInput::make('reason')->label('Motivo')->required()->maxLength(200)])
            ->action(fn (Business $record, array $data) => app(SubscriptionService::class)->suspend($record, $data['reason']));
    }

    public static function reactivateAction(): Action
    {
        return Action::make('reactivate')
            ->label('Reactivar')
            ->icon(Heroicon::OutlinedPlayCircle)
            ->color('success')
            ->visible(fn (Business $record) => $record->suspended_at !== null)
            ->requiresConfirmation()
            ->action(fn (Business $record) => app(SubscriptionService::class)->reactivate($record));
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\UsersRelationManager::class,
            RelationManagers\StaffRelationManager::class,
            RelationManagers\ServicesRelationManager::class,
            RelationManagers\AppointmentsRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
            RelationManagers\MessageCreditsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBusinesses::route('/'),
            'create' => Pages\CreateBusiness::route('/nuevo'),
            'view' => ViewBusiness::route('/{record}'),
            'edit' => Pages\EditBusiness::route('/{record}/editar'),
        ];
    }
}
