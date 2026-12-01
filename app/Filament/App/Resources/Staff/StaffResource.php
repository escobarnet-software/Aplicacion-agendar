<?php

namespace App\Filament\App\Resources\Staff;

use App\Enums\BookingMode;
use App\Enums\UserRole;
use App\Filament\App\Concerns\LabelsByMode;
use App\Filament\App\Resources\Staff\Pages\CreateStaff;
use App\Filament\App\Resources\Staff\Pages\EditStaff;
use App\Filament\App\Resources\Staff\Pages\ListStaff;
use App\Filament\App\Resources\Staff\RelationManagers\TimeOffRelationManager;
use App\Models\Staff;
use App\Models\User;
use App\Models\WorkingHour;
use App\Services\PlanLimitService;
use App\Services\ScheduleService;
use App\Support\Avatar;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class StaffResource extends Resource
{
    protected static ?string $model = Staff::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Mi negocio';

    protected static ?string $modelLabel = 'profesional';

    protected static ?string $pluralModelLabel = 'profesionales';

    protected static ?string $slug = 'profesionales';

    protected static ?int $navigationSort = 20;

    use LabelsByMode;

    public static function getModelLabel(): string
    {
        return mb_strtolower(static::mode()->resourceLabel());
    }

    public static function getPluralModelLabel(): string
    {
        return mb_strtolower(static::mode()->resourceLabel(true));
    }

    public static function getNavigationLabel(): string
    {
        return static::mode()->resourceLabel(true);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::mode() !== BookingMode::Orders;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name')->label('Nombre')
                        ->placeholder(fn () => match (static::mode()) {
                            BookingMode::Tables => 'Mesa 4 (terraza)',
                            BookingMode::Spaces => 'Cancha 1',
                            BookingMode::Stays => 'Habitación 101',
                            default => 'Dra. Ana Martínez',
                        })->required()->maxLength(120),
                    TextInput::make('specialty')
                        ->label(fn () => static::mode() === BookingMode::Appointments ? 'Especialidad' : 'Descripción corta')
                        ->placeholder(fn () => match (static::mode()) {
                            BookingMode::Tables => 'Junto a la ventana',
                            BookingMode::Spaces => 'Grama sintética, techada',
                            BookingMode::Stays => 'Vista al mar, cama queen',
                            default => 'Ortodoncista',
                        })->maxLength(120),
                    TextInput::make('capacity')
                        ->label(fn () => match (static::mode()) {
                            BookingMode::Tables => 'Personas (sillas)',
                            BookingMode::Stays => 'Huéspedes máximos',
                            default => 'Capacidad (personas)',
                        })
                        ->helperText(fn () => static::mode() === BookingMode::Tables ? 'Para una reserva se usa la mesa más pequeña donde quepan todos.' : null)
                        ->numeric()->minValue(1)->maxValue(500)
                        ->required(fn () => static::mode()->asksPartySize())
                        ->visible(fn () => static::mode()->usesCapacity()),
                    ColorPicker::make('color')->label('Color en la agenda')->default('#2563EB')->required(),
                    Select::make('user_id')
                        ->visible(fn () => static::mode() === BookingMode::Appointments)
                        ->label('Usuario para entrar al panel (opcional)')
                        ->helperText('Si lo vincula, este profesional verá solo su propia agenda.')
                        ->options(fn () => User::query()
                            ->where('business_id', Filament::getTenant()?->getKey())
                            ->where('role', UserRole::Professional)
                            ->pluck('name', 'id'))
                        ->native(false),
                    FileUpload::make('photo_path')
                        ->label('Foto')
                        ->image()
                        ->avatar()
                        ->disk('public')
                        ->directory('staff')
                        ->maxSize(2048),
                    Toggle::make('is_active')->label(fn () => static::mode() === BookingMode::Appointments ? 'Recibe citas' : 'Disponible para reservar')->default(true),
                ]),
            Section::make(fn () => static::mode() === BookingMode::Appointments ? 'Servicios que atiende' : static::mode()->offeringLabel(true).' que se pueden apartar aquí')
                ->schema([
                    CheckboxList::make('services')
                        ->hiddenLabel()
                        ->relationship('services', 'name')
                        ->columns(['default' => 1, 'md' => 2])
                        ->bulkToggleable(),
                ]),
            Section::make('Horario de atención')
                ->schema([
                    Select::make('schedule_mode')
                        ->label('Tipo de horario')
                        ->options([
                            Staff::MODE_FIXED => 'Horario del negocio (fijo)',
                            Staff::MODE_CUSTOM => 'Horario personalizado',
                        ])
                        ->default(Staff::MODE_FIXED)
                        ->required()
                        ->live()
                        ->native(false)
                        ->helperText(fn () => 'Horario del negocio: '.ScheduleService::describe(app(ScheduleService::class)->businessHours(Filament::getTenant())).'. Se cambia en Configuración.'),
                    Repeater::make('workingHours')
                        ->visible(fn (Get $get) => $get('schedule_mode') === Staff::MODE_CUSTOM)
                        ->hiddenLabel()
                        ->relationship('workingHours')
                        ->addActionLabel('Agregar horario')
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->columns(['default' => 3])
                        ->schema([
                            Select::make('day_of_week')->label('Día')->options(WorkingHour::DAYS)->required()->native(false),
                            TimePicker::make('starts_at')->label('Desde')->seconds(false)->required()->native(false)->minutesStep(15),
                            TimePicker::make('ends_at')->label('Hasta')->seconds(false)->required()->native(false)->minutesStep(15)
                                ->rule(fn (Get $get) => function (string $attribute, $value, Closure $fail) use ($get) {
                                    if ($get('starts_at') && $value && $value <= $get('starts_at')) {
                                        $fail('La hora final debe ser después de la inicial.');
                                    }
                                }),
                        ])
                        ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                            $data['business_id'] = Filament::getTenant()->getKey();

                            return $data;
                        }),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->circular()->defaultImageUrl(fn (Staff $r) => Avatar::dataUri($r->name, $r->color)),
                TextColumn::make('name')->label('Nombre')->searchable()->weight('medium')->description(fn (Staff $r) => $r->specialty),
                ColorColumn::make('color')->label('Color'),
                TextColumn::make('services_count')->label('Servicios')->counts('services')->alignCenter(),
                TextColumn::make('user.email')->label('Acceso')->placeholder('Sin acceso')->toggleable(),
                ToggleColumn::make('is_active')->label('Activo')
                    ->beforeStateUpdated(function (Staff $record, bool $state) {
                        if ($state && ! app(PlanLimitService::class)->canAddStaff(Filament::getTenant())) {
                            Notification::make()->danger()
                                ->title('Llegó al límite de profesionales de su plan')
                                ->body('Cámbiese a un plan superior para activar más profesionales.')
                                ->send();

                            throw new Halt;
                        }
                    }),
            ])
            ->recordActions([EditAction::make()])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('Agregue a su equipo')
            ->emptyStateDescription('Cada profesional tiene su horario y su propia columna en la agenda.');
    }

    public static function getRelations(): array
    {
        return [TimeOffRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/nuevo'),
            'edit' => EditStaff::route('/{record}/editar'),
        ];
    }
}
