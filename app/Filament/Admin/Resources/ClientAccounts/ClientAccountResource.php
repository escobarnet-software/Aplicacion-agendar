<?php

namespace App\Filament\Admin\Resources\ClientAccounts;

use App\Filament\Admin\Support\RestrictionActions;
use App\Models\ClientAccount;
use App\Rules\SalvadoranPhone;
use App\Rules\ValidFullName;
use App\Support\FullName;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

/** Cuentas de clientes finales en toda la plataforma. */
class ClientAccountResource extends Resource
{
    protected static ?string $model = ClientAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Usuarios';

    protected static ?string $modelLabel = 'cuenta de cliente';

    protected static ?string $pluralModelLabel = 'clientes de la app';

    protected static ?string $navigationLabel = 'Clientes de la app';

    protected static ?string $slug = 'cuentas-clientes';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $n = ClientAccount::restricted()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Clientes restringidos o baneados';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre completo')->required()->rule(new ValidFullName)->dehydrateStateUsing(fn ($state) => FullName::normalize($state)),
            TextInput::make('email')->label('Correo')->email()->required()->unique(ignoreRecord: true),
            TextInput::make('phone')->label('WhatsApp (para entrar)')->required()->rule(new SalvadoranPhone)
                ->formatStateUsing(fn ($state) => Phone::display($state))->dehydrateStateUsing(fn ($state) => Phone::normalize($state)),
            TextInput::make('password')->label('Nueva contraseña')->password()->revealable()
                ->dehydrated(fn ($state) => filled($state))->dehydrateStateUsing(fn ($state) => Hash::make($state)),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->weight('medium')
                    ->description(fn (ClientAccount $r) => $r->hasFullName() ? null : 'Nombre incompleto: deberá completarlo'),
                TextColumn::make('phone')->label('WhatsApp')->formatStateUsing(fn ($state) => Phone::display($state))->searchable(),
                IconColumn::make('verified')->label('Verificada')->boolean()->alignCenter()
                    ->state(fn (ClientAccount $r) => $r->isVerified()),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('customers_count')->label('Negocios')->counts('customers'),
                RestrictionActions::statusColumn(),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('verify')->label('Marcar como verificada')->icon('heroicon-o-check-badge')->color('success')
                    ->visible(fn (ClientAccount $r) => ! $r->isVerified())
                    ->requiresConfirmation()
                    ->modalDescription('Úselo solo si confirmó por otro medio que el correo y el teléfono son de esta persona.')
                    ->action(fn (ClientAccount $r) => $r->markVerified()),
                ActionGroup::make(RestrictionActions::row())->label('Acceso')->icon('heroicon-o-shield-exclamation'),
            ])
            ->filters([
                RestrictionActions::statusFilter(),
                TernaryFilter::make('verified')->label('Teléfono verificado')
                    ->queries(true: fn ($q) => $q->whereNotNull('phone_verified_at'), false: fn ($q) => $q->whereNull('phone_verified_at')),
                Filter::make('incomplete_name')->label('Nombre incompleto (un solo nombre)')
                    ->query(fn ($query) => $query->whereRaw("position(' ' in trim(name)) = 0")),
            ])
            ->toolbarActions([BulkActionGroup::make(RestrictionActions::bulk())]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageClientAccounts::route('/')];
    }
}
