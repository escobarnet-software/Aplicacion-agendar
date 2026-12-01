<?php

namespace App\Filament\App\Resources\Products;

use App\Filament\App\Resources\Products\Pages\ManageProducts;
use App\Models\Business;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use UnitEnum;

/** Menú para pedidos para recoger. */
class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Mi negocio';

    protected static ?string $modelLabel = 'producto';

    protected static ?string $pluralModelLabel = 'productos';

    protected static ?string $navigationLabel = 'Menú';

    protected static ?string $slug = 'menu';

    protected static ?int $navigationSort = 11;

    public static function canAccess(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Business && $tenant->planAllowsOrders() && auth()->user()?->managesAllAppointments();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('Nombre')->placeholder('Pupusas revueltas (3)')->required()->maxLength(120)->columnSpanFull(),
                TextInput::make('category')->label('Categoría')->placeholder('Platos fuertes')->maxLength(60)
                    ->datalist(fn () => Product::query()->whereNotNull('category')->distinct()->pluck('category')->all()),
                TextInput::make('price')->label('Precio')->prefix('$')->numeric()->minValue(0)->step(0.01)->required(),
                Textarea::make('description')->label('Descripción (opcional)')->rows(2)->maxLength(300)->columnSpanFull(),
                FileUpload::make('photo_path')->label('Foto (opcional)')->image()->disk('public')->directory('menu')->maxSize(2048),
                Toggle::make('is_active')->label('Disponible')->helperText('Apáguelo cuando se acabe.')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->defaultGroup(Group::make('category')->label('Categoría')->getTitleFromRecordUsing(fn (Product $p) => $p->category ?: 'Sin categoría'))
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->square()->size(44),
                TextColumn::make('name')->label('Producto')->searchable()->weight('medium')->description(fn (Product $p) => $p->description),
                TextColumn::make('price')->label('Precio')->money('USD')->alignEnd(),
                ToggleColumn::make('is_active')->label('Disponible'),
            ])
            ->recordActions([EditAction::make()->slideOver(), DeleteAction::make()])
            ->emptyStateIcon(Heroicon::OutlinedBookOpen)
            ->emptyStateHeading('Su menú está vacío')
            ->emptyStateDescription('Agregue los productos que sus clientes pueden pedir para recoger.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageProducts::route('/')];
    }
}
