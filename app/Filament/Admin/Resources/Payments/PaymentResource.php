<?php

namespace App\Filament\Admin\Resources\Payments;

use App\Enums\PaymentMethod;
use App\Filament\Admin\Resources\Payments\Pages\ListPayments;
use App\Models\SubscriptionPayment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = SubscriptionPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Facturación';

    protected static ?string $modelLabel = 'pago';

    protected static ?string $pluralModelLabel = 'pagos';

    protected static ?string $slug = 'pagos';

    public static function canCreate(): bool
    {
        return false; // se registran desde la ficha del negocio
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['business', 'plan', 'recorder']))
            ->columns([
                TextColumn::make('created_at')->label('Registrado')->dateTime('d/m/Y g:i A')->sortable(),
                TextColumn::make('business.name')->label('Negocio')->searchable(),
                TextColumn::make('plan.name')->label('Plan')->badge()->color('gray'),
                TextColumn::make('period')->label('Período')->state(fn (SubscriptionPayment $r) => $r->period_start->format('d/m/Y').' – '.$r->period_end->format('d/m/Y')),
                TextColumn::make('method')->label('Método')->badge(),
                TextColumn::make('reference')->label('Referencia')->placeholder('—')->toggleable(),
                TextColumn::make('amount')->label('Monto')->money('USD')->alignEnd()->summarize(Sum::make()->money('USD')->label('Total')),
                TextColumn::make('recorder.name')->label('Registró')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('method')->label('Método')->options(PaymentMethod::class),
                SelectFilter::make('business_id')->label('Negocio')->relationship('business', 'name')->searchable(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPayments::route('/')];
    }
}
