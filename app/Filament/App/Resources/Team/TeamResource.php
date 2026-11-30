<?php

namespace App\Filament\App\Resources\Team;

use App\Enums\UserRole;
use App\Filament\App\Resources\Team\Pages\ManageTeam;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/** Usuarios que entran al panel del negocio. */
class TeamResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Cuenta';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'equipo y accesos';

    protected static ?string $navigationLabel = 'Equipo y accesos';

    protected static ?string $slug = 'equipo';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(120),
            TextInput::make('email')->label('Correo')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('role')
                ->label('Rol')
                ->options(collect(UserRole::teamRoles())->mapWithKeys(fn (UserRole $r) => [$r->value => $r->getLabel()]))
                ->helperText('Recepcionista: toda la agenda, sin configuración ni facturación. Profesional: solo su agenda.')
                ->required()
                ->native(false),
            TextInput::make('password')
                ->label('Contraseña')
                ->password()
                ->revealable()
                ->rule(Password::default())
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->dehydrateStateUsing(fn (string $state) => Hash::make($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Déjela vacía para no cambiarla.' : 'Compártala con la persona; podrá cambiarla en su perfil.'),
            Toggle::make('is_active')->label('Puede entrar')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->weight('medium'),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('role')->label('Rol')->badge(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (User $record) => $record->id === auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTeam::route('/')];
    }
}
