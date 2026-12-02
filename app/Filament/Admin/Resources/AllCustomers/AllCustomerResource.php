<?php

namespace App\Filament\Admin\Resources\AllCustomers;

use App\Models\Customer;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AllCustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?string $modelLabel = 'cliente final';

    protected static ?string $pluralModelLabel = 'clientes de todos los negocios';

    protected static ?string $navigationLabel = 'Clientes finales';

    protected static ?string $slug = 'clientes-finales';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('email')->label('Correo')->email(),
            TextInput::make('no_show_count')->label('Inasistencias')->numeric()->minValue(0),
            Textarea::make('notes')->label('Notas')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['business', 'clientAccount']))
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->weight('medium'),
                TextColumn::make('phone')->label('WhatsApp')->formatStateUsing(fn ($state) => Phone::display($state))->searchable(),
                TextColumn::make('business.name')->label('Negocio')->searchable(),
                TextColumn::make('appointments_count')->label('Citas')->counts('appointments'),
                TextColumn::make('no_show_count')->label('Inasistencias')->badge()->color(fn (int $state) => $state ? 'danger' : 'gray'),
                IconColumn::make('client_account_id')->label('Tiene cuenta')->boolean()->state(fn (Customer $r) => $r->client_account_id !== null),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y')->sortable(),
            ])
            ->filters([SelectFilter::make('business_id')->label('Negocio')->relationship('business', 'name')->searchable()])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAllCustomers::route('/')];
    }
}
