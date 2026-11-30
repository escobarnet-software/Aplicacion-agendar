<?php

namespace App\Filament\Admin\Resources\AuditLogs;

use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $modelLabel = 'registro';

    protected static ?string $pluralModelLabel = 'bitácora';

    protected static ?string $navigationLabel = 'Bitácora';

    protected static ?string $slug = 'bitacora';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['business', 'user', 'impersonator']))
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y g:i A')->sortable(),
                TextColumn::make('action')->label('Acción')->badge()->color(fn (string $state) => str_starts_with($state, 'soporte') ? 'warning' : 'gray')->searchable(),
                TextColumn::make('business.name')->label('Negocio')->placeholder('—')->searchable(),
                TextColumn::make('user.email')->label('Usuario')->placeholder('Sistema'),
                TextColumn::make('impersonator.email')->label('Soporte (entró como)')->placeholder('—'),
                TextColumn::make('meta')->label('Detalle')->formatStateUsing(fn ($state) => collect($state)->map(fn ($v, $k) => "{$k}: ".(is_scalar($v) ? $v : json_encode($v)))->implode(' · '))->wrap()->limit(120),
                TextColumn::make('ip')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')->label('Acción')->options(fn () => AuditLog::query()->distinct()->orderBy('action')->pluck('action', 'action')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditLogs::route('/')];
    }
}
