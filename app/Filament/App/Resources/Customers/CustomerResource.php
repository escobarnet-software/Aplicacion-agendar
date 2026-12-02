<?php

namespace App\Filament\App\Resources\Customers;

use App\Filament\App\Resources\Customers\Pages\ListCustomers;
use App\Filament\App\Resources\Customers\Pages\ViewCustomer;
use App\Filament\App\Resources\Customers\RelationManagers\AppointmentsRelationManager;
use App\Models\Customer;
use App\Rules\SalvadoranPhone;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Agenda';

    protected static ?string $modelLabel = 'cliente';

    protected static ?string $pluralModelLabel = 'clientes';

    protected static ?string $slug = 'clientes';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'email'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre completo')->required()->maxLength(120),
            TextInput::make('phone')
                ->label('WhatsApp')
                ->prefix('+503')
                ->placeholder('7000-1234')
                ->tel()
                ->required()
                ->rule(new SalvadoranPhone)
                ->formatStateUsing(fn (?string $state) => $state ? Phone::display($state) : null)
                ->dehydrateStateUsing(fn (?string $state) => Phone::normalize($state))
                ->unique(
                    table: 'customers',
                    column: 'phone',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule) => $rule->where('business_id', filament()->getTenant()?->getKey()),
                )
                ->validationMessages(['unique' => 'Ya existe un cliente con ese número.']),
            TextInput::make('email')->label('Correo (opcional)')->email()->maxLength(255),
            Toggle::make('whatsapp_consent')
                ->label('Autoriza recibir recordatorios por WhatsApp')
                ->helperText('Requerido para enviarle mensajes automáticos.')
                ->default(true)
                ->afterStateHydrated(fn (Toggle $component, ?Customer $record) => $component->state($record ? $record->whatsapp_consent_at !== null : true))
                ->dehydrated(false),
            Textarea::make('notes')->label('Notas internas')->rows(3)->columnSpanFull(),
        ])->columns(['default' => 1, 'md' => 2]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(['default' => 2, 'md' => 4])->schema([
                TextEntry::make('phone')->label('WhatsApp')->formatStateUsing(fn ($state) => Phone::display($state))
                    ->url(fn (Customer $r) => 'https://wa.me/'.Phone::forWhatsapp($r->phone), true)->color('primary'),
                TextEntry::make('email')->label('Correo')->placeholder('—'),
                TextEntry::make('clientAccount.email')->label('Correo de su cuenta')->placeholder('Sin cuenta')->copyable(),
                TextEntry::make('no_show_count')->label('Inasistencias')->badge()
                    ->color(fn (int $state) => $state === 0 ? 'success' : ($state < 3 ? 'warning' : 'danger')),
                IconEntry::make('whatsapp_consent_at')->label('Acepta WhatsApp')->boolean()
                    ->state(fn (Customer $r) => $r->hasWhatsappConsent()),
                TextEntry::make('blocked_at')->label('Reservas en línea')->badge()
                    ->state(fn (Customer $r) => $r->blocked_at ? 'Bloqueado: '.($r->block_reason ?: 'por el negocio') : 'Permitidas')
                    ->color(fn (Customer $r) => $r->blocked_at ? 'danger' : 'success')->columnSpan(2),
                TextEntry::make('notes')->label('Notas')->placeholder('Sin notas')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable()->weight('medium'),
                TextColumn::make('phone')->label('WhatsApp')->searchable()
                    ->formatStateUsing(fn ($state) => Phone::display($state)),
                TextColumn::make('appointments_count')->label('Citas')->counts('appointments')->alignCenter()->sortable(),
                TextColumn::make('no_show_count')->label('Inasistencias')->badge()->alignCenter()->sortable()
                    ->color(fn (int $state) => $state === 0 ? 'gray' : ($state < 3 ? 'warning' : 'danger')),
                IconColumn::make('client_account_id')->label('Tiene cuenta')->boolean()->alignCenter()
                    ->state(fn (Customer $r) => $r->client_account_id !== null)->toggleable(),
                IconColumn::make('whatsapp_consent_at')->label('WhatsApp')->boolean()->alignCenter()
                    ->state(fn (Customer $r) => $r->hasWhatsappConsent()),
                TextColumn::make('blocked_at')->label('Reservas en línea')->badge()->alignCenter()
                    ->state(fn (Customer $r) => $r->blocked_at ? 'Bloqueado' : 'Permitidas')
                    ->color(fn (Customer $r) => $r->blocked_at ? 'danger' : 'gray')
                    ->tooltip(fn (Customer $r) => $r->block_reason),
                TextColumn::make('created_at')->label('Cliente desde')->date('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('no_shows')->label('Con inasistencias')
                    ->query(fn (Builder $query) => $query->where('no_show_count', '>', 0)),
                Filter::make('blocked')->label('Bloqueados')
                    ->query(fn (Builder $query) => $query->whereNotNull('blocked_at')),
                Filter::make('no_consent')->label('Sin permiso de WhatsApp')
                    ->query(fn (Builder $query) => $query->whereNull('whatsapp_consent_at')),
            ])
            ->recordActions([ViewAction::make(), static::blockAction(), static::unblockAction()])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading('Todavía no hay clientes')
            ->emptyStateDescription('Se agregan solos cuando reservan, o puede importarlos desde un archivo CSV.');
    }

    public static function getRelations(): array
    {
        return [AppointmentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }

    /** Impide que este cliente pida citas en línea (el negocio sí puede seguir agendándolo). */
    public static function blockAction(): Action
    {
        return Action::make('block')
            ->label('Bloquear reservas en línea')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (Customer $record) => ! $record->blocked_at && auth()->user()->managesAllAppointments())
            ->schema([TextInput::make('reason')->label('Motivo (solo lo ve su equipo)')->maxLength(200)->placeholder('Reserva y no llega')])
            ->modalDescription('Ya no podrá pedir citas en su página ni en la app. Usted sí puede seguir creándole citas desde el panel.')
            ->action(function (Customer $record, array $data) {
                $record->forceFill(['blocked_at' => now(), 'block_reason' => $data['reason'] ?: 'Bloqueado por el negocio'])->save();
                Notification::make()->success()->title('Cliente bloqueado para reservas en línea')->send();
            });
    }

    public static function unblockAction(): Action
    {
        return Action::make('unblock')
            ->label('Desbloquear')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('success')
            ->visible(fn (Customer $record) => (bool) $record->blocked_at && auth()->user()->managesAllAppointments())
            ->requiresConfirmation()
            ->modalDescription('Podrá volver a pedir citas en línea. Su contador de inasistencias vuelve a cero.')
            ->action(function (Customer $record) {
                $record->forceFill(['blocked_at' => null, 'block_reason' => null, 'no_show_count' => 0])->save();
                Notification::make()->success()->title('Cliente desbloqueado')->send();
            });
    }

    /** Guarda el consentimiento como fecha (evidencia), no como booleano. */
    public static function applyConsent(Customer $customer, bool $consent): void
    {
        if ($consent && $customer->whatsapp_consent_at === null) {
            $customer->whatsapp_consent_at = now();
        } elseif (! $consent) {
            $customer->whatsapp_consent_at = null;
        }
    }
}
