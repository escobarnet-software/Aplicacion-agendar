<?php

namespace App\Filament\Admin\Resources\AllAppointments;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AllAppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?string $modelLabel = 'cita';

    protected static ?string $pluralModelLabel = 'citas de todos los negocios';

    protected static ?string $navigationLabel = 'Citas';

    protected static ?string $slug = 'citas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')->label('Estado')->options(AppointmentStatus::class)->required()->native(false),
            Textarea::make('notes')->label('Notas')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['business', 'customer', 'service', 'staff']))
            ->columns([
                TextColumn::make('starts_at')->label('Fecha')->dateTime('d/m/Y g:i A')->sortable(),
                TextColumn::make('business.name')->label('Negocio')->searchable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable(),
                TextColumn::make('service.name')->label('Servicio')->toggleable(),
                TextColumn::make('staff.name')->label('Profesional')->toggleable(),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('source')->label('Origen')->badge()->color('gray'),
                TextColumn::make('price')->label('Precio')->money('USD'),
                TextColumn::make('created_at')->label('Creada')->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('business_id')->label('Negocio')->relationship('business', 'name')->searchable(),
                SelectFilter::make('status')->label('Estado')->options(AppointmentStatus::class)->multiple(),
                SelectFilter::make('source')->label('Origen')->options(AppointmentSource::class),
                Filter::make('range')->schema([
                    DatePicker::make('from')->label('Desde')->native(false),
                    DatePicker::make('until')->label('Hasta')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->where('starts_at', '>=', CarbonImmutable::parse($d, 'America/El_Salvador')->startOfDay()))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->where('starts_at', '<=', CarbonImmutable::parse($d, 'America/El_Salvador')->endOfDay()))),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAllAppointments::route('/')];
    }
}
