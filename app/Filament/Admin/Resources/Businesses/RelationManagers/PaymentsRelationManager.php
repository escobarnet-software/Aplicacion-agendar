<?php

namespace App\Filament\Admin\Resources\Businesses\RelationManagers;

use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Pagos';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Registrado')->date('d/m/Y'),
                TextColumn::make('plan.name')->label('Plan'),
                TextColumn::make('period_start')->label('Desde')->date('d/m/Y'),
                TextColumn::make('period_end')->label('Hasta')->date('d/m/Y'),
                TextColumn::make('method')->label('Método')->badge(),
                TextColumn::make('reference')->label('Referencia')->placeholder('—'),
                TextColumn::make('amount')->label('Monto')->money('USD'),
            ])
            ->recordActions([DeleteAction::make()->modalDescription('Borrar el pago no cambia la fecha de acceso del negocio; ajústela en Editar si hace falta.')]);
    }
}
