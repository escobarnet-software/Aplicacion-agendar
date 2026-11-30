<?php

namespace App\Filament\Admin\Resources\Businesses\RelationManagers;

use App\Models\MessageCredit;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessageCreditsRelationManager extends RelationManager
{
    protected static string $relationship = 'messageCredits';

    protected static ?string $title = 'Paquetes de mensajes comprados';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Compra')->date('d/m/Y'),
                TextColumn::make('pack.name')->label('Paquete')->placeholder('—'),
                TextColumn::make('messages')->label('Mensajes')->numeric(),
                TextColumn::make('remaining')->label('Quedan')->numeric()->badge()
                    ->color(fn (MessageCredit $r) => $r->remaining === 0 || $r->expires_at->isPast() ? 'gray' : 'success'),
                TextColumn::make('price')->label('Precio')->money('USD'),
                TextColumn::make('expires_at')->label('Vence')->date('d/m/Y'),
                TextColumn::make('reference')->label('Referencia')->placeholder('—'),
            ])
            ->emptyStateHeading('Sin paquetes comprados');
    }
}
