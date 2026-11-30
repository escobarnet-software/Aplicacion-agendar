<?php

namespace App\Filament\Admin\Resources\WhatsappAccounts;

use App\Models\WhatsappAccount;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WhatsappAccountResource extends Resource
{
    protected static ?string $model = WhatsappAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?string $modelLabel = 'conexión de WhatsApp';

    protected static ?string $pluralModelLabel = 'conexiones de WhatsApp';

    protected static ?string $slug = 'whatsapp';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('phone_number_id')->label('ID del número')->required(),
            TextInput::make('waba_id')->label('ID de la cuenta Business'),
            TextInput::make('display_phone')->label('Número visible'),
            Select::make('status')->label('Estado')->options(['pendiente' => 'Pendiente', 'conectado' => 'Conectado', 'error' => 'Error'])->native(false),
            TextInput::make('access_token')->label('Nuevo token (opcional)')->password()->revealable()->dehydrated(fn ($state) => filled($state))->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('business'))
            ->columns([
                TextColumn::make('business.name')->label('Negocio')->searchable()->weight('medium'),
                TextColumn::make('display_phone')->label('Número')->placeholder('—'),
                TextColumn::make('phone_number_id')->label('ID del número')->copyable()->toggleable(),
                TextColumn::make('status')->label('Estado')->badge()->color(fn ($state) => match ($state) {
                    'conectado' => 'success', 'error' => 'danger', default => 'warning'
                }),
                TextColumn::make('last_error')->label('Último error')->placeholder('—')->wrap()->limit(60),
                TextColumn::make('verified_at')->label('Verificado')->since(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageWhatsappAccounts::route('/')];
    }
}
