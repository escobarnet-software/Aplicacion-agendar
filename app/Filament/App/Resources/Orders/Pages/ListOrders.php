<?php

namespace App\Filament\App\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\App\Resources\Orders\OrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Anotar pedido')];
    }

    public function getTabs(): array
    {
        $tz = 'America/El_Salvador';
        $today = now($tz)->startOfDay();

        return [
            'por_confirmar' => Tab::make('Por confirmar')->badgeColor('warning')
                ->badge(fn () => OrderResource::getEloquentQuery()->where('status', OrderStatus::Received)->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Received)),
            'en_curso' => Tab::make('En preparación y listos')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Ready])),
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereBetween('pickup_at', [$today, $today->copy()->endOfDay()])),
            'todos' => Tab::make('Todos')->modifyQueryUsing(fn (Builder $query) => $query->reorder('pickup_at', 'desc')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return OrderResource::getEloquentQuery()->where('status', OrderStatus::Received)->exists() ? 'por_confirmar' : 'en_curso';
    }
}
