<?php

namespace App\Filament\Admin\Resources\MessageLogs;

use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Models\MessageLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MessageLogResource extends Resource
{
    protected static ?string $model = MessageLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?string $modelLabel = 'mensaje';

    protected static ?string $pluralModelLabel = 'mensajes de WhatsApp';

    protected static ?string $navigationLabel = 'Mensajes';

    protected static ?string $slug = 'mensajes';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('business'))
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y g:i A')->sortable(),
                TextColumn::make('business.name')->label('Negocio')->searchable(),
                TextColumn::make('template')->label('Mensaje')->badge()->color('gray'),
                TextColumn::make('direction')->label('Sentido')->formatStateUsing(fn ($state) => $state === 'in' ? 'Entrante' : 'Saliente'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('charged_to')->label('Cobrado a')->placeholder('—')->toggleable(),
                TextColumn::make('estimated_cost')->label('Costo')->money('USD', divideBy: 1)->summarize(Sum::make()->money('USD')->label('Total')),
                TextColumn::make('error')->label('Error')->placeholder('—')->wrap()->limit(80)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('business_id')->label('Negocio')->relationship('business', 'name')->searchable(),
                SelectFilter::make('status')->label('Estado')->options(MessageStatus::class)->multiple(),
                SelectFilter::make('template')->label('Mensaje')->options(MessageTemplate::class),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMessageLogs::route('/')];
    }
}
