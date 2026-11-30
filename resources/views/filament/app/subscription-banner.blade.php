@php
    use App\Enums\SubscriptionState;
    use App\Services\SubscriptionService;

    $business = filament()->getTenant();
    $service = app(SubscriptionService::class);
    $state = $business ? $service->state($business) : null;
    $days = $business ? $service->daysLeft($business) : 0;
    $plural = $days === 1 ? 'día' : 'días';

    [$tone, $message] = match ($state) {
        SubscriptionState::Trial => $days <= 5
            ? ['info', "Le quedan {$days} {$plural} de prueba gratis. Elija un plan para no perder sus recordatorios."]
            : [null, null],
        SubscriptionState::Grace => ['warning', "Su suscripción venció. Tiene {$days} {$plural} de gracia antes de que el panel pase a solo lectura."],
        SubscriptionState::ReadOnly => ['danger', 'Su suscripción está vencida: puede consultar todo, pero no crear ni modificar citas. Renueve para reactivar.'],
        SubscriptionState::Suspended => ['danger', 'Su cuenta está suspendida. Escríbanos para resolverlo.'],
        default => [null, null],
    };

    $styles = [
        'info' => 'bg-primary-600 text-white',
        'warning' => 'bg-amber-400 text-amber-950',
        'danger' => 'bg-rose-600 text-white',
    ];
@endphp

@if ($message)
    <div role="status" class="{{ $styles[$tone] }} px-4 py-2.5 text-center text-sm font-medium">
        {{ $message }}
        @if (auth()->user()?->isOwner())
            <a href="{{ \App\Filament\App\Pages\MySubscription::getUrl() }}" class="ms-2 underline underline-offset-2 hover:no-underline">Ver planes</a>
        @endif
    </div>
@endif
