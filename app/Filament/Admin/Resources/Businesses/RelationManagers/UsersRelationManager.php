<?php

namespace App\Filament\Admin\Resources\Businesses\RelationManagers;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use STS\FilamentImpersonate\Actions\Impersonate;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Usuarios';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('email')->label('Correo')->email()->required()->unique(ignoreRecord: true),
            Select::make('role')->label('Rol')->options(collect(UserRole::teamRoles())->mapWithKeys(fn ($r) => [$r->value => $r->getLabel()]))->required()->native(false),
            TextInput::make('password')->label('Nueva contraseña')->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))->dehydrateStateUsing(fn ($state) => Hash::make($state)),
            Toggle::make('is_active')->label('Puede entrar')->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->weight('medium'),
                TextColumn::make('email')->label('Correo')->copyable(),
                TextColumn::make('role')->label('Rol')->badge(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y'),
            ])
            ->headerActions([CreateAction::make()->label('Agregar usuario')->mutateDataUsing(fn (array $d) => $d + ['email_verified_at' => now()])])
            ->recordActions([
                Impersonate::make()->label('Entrar como')->redirectTo(fn (User $record) => url('/app/'.$this->getOwnerRecord()->slug)),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
