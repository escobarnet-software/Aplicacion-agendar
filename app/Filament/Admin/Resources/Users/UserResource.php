<?php

namespace App\Filament\Admin\Resources\Users;

use App\Enums\UserRole;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use STS\FilamentImpersonate\Actions\Impersonate;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Clientes';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios de negocios';

    protected static ?string $slug = 'usuarios';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('email')->label('Correo')->email()->required()->unique(ignoreRecord: true),
            Select::make('business_id')->label('Negocio')->relationship('business', 'name')->searchable()->preload()
                ->required(fn ($get) => $get('role') !== UserRole::SuperAdmin->value),
            Select::make('role')->label('Rol')->options(UserRole::class)->required()->native(false)->live(),
            TextInput::make('phone')->label('Teléfono'),
            TextInput::make('password')->label('Contraseña')->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))->dehydrateStateUsing(fn ($state) => Hash::make($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Déjela vacía para no cambiarla.' : null),
            Toggle::make('is_active')->label('Puede entrar')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('business'))
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->weight('medium'),
                TextColumn::make('email')->label('Correo')->searchable()->copyable(),
                TextColumn::make('business.name')->label('Negocio')->placeholder('Escobar Net')->searchable(),
                TextColumn::make('role')->label('Rol')->badge(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
                IconColumn::make('email_verified_at')->label('Verificado')->boolean()->state(fn (User $r) => $r->email_verified_at !== null),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Rol')->options(UserRole::class),
                SelectFilter::make('business_id')->label('Negocio')->relationship('business', 'name')->searchable(),
            ])
            ->recordActions([
                Impersonate::make()->label('Entrar como')->redirectTo(fn (User $r) => url('/app/'.$r->business?->slug)),
                EditAction::make(),
                DeleteAction::make()->hidden(fn (User $r) => $r->id === auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUsers::route('/')];
    }
}
