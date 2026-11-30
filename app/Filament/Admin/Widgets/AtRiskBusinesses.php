<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\Businesses\BusinessResource;
use App\Models\Business;
use App\Services\PlatformMetrics;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Negocios sin citas nuevas en 7 días: hay que llamarlos antes de que cancelen. */
class AtRiskBusinesses extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $ids = app(PlatformMetrics::class)->atRisk()->pluck('id');

        return $table
            ->heading('Negocios en riesgo')
            ->description('Sin citas nuevas en los últimos '.config('saas.at_risk_days').' días.')
            ->query(fn () => Business::query()->with(['plan', 'owner'])->whereIn('id', $ids))
            ->columns([
                TextColumn::make('name')->label('Negocio')->weight('medium'),
                TextColumn::make('plan.name')->label('Plan')->badge()->color('gray'),
                TextColumn::make('state')->label('Estado')->badge()->state(fn (Business $r) => $r->subscriptionState()),
                TextColumn::make('owner.name')->label('Dueño'),
                TextColumn::make('phone')->label('Teléfono')->formatStateUsing(fn ($state) => Phone::display($state)),
            ])
            ->recordActions([
                Action::make('whatsapp')->label('Escribir')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->url(fn (Business $r) => $r->phone ? 'https://wa.me/'.Phone::forWhatsapp($r->phone) : null, true),
                Action::make('open')->label('Ver')->url(fn (Business $r) => BusinessResource::getUrl('view', ['record' => $r])),
            ])
            ->emptyStateHeading('Ningún negocio en riesgo')
            ->emptyStateDescription('Todos crearon citas en la última semana.')
            ->paginated([10, 25]);
    }
}
