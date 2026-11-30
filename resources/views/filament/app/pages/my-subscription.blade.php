<x-filament-panels::page>
    {{-- Estado actual --}}
    <div class="grid gap-4 md:grid-cols-3">
        <x-filament::section class="md:col-span-1">
            <p class="text-sm text-gray-500 dark:text-gray-400">Plan actual</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $business->plan?->name ?? 'Sin plan' }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-filament::badge :color="$state->getColor()">{{ $state->getLabel() }}</x-filament::badge>
                @if ($endsAt)
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $endsAt->isFuture() ? 'hasta el' : 'venció el' }} {{ $endsAt->timezone('America/El_Salvador')->translatedFormat('j \d\e F Y') }}
                    </span>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Profesionales activos</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">
                {{ $staffUsed }} <span class="text-base font-normal text-gray-500">de {{ $business->plan?->max_staff ?? 0 }}</span>
            </p>
        </x-filament::section>

        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Mensajes este mes</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">
                {{ number_format($messagesUsed) }} <span class="text-base font-normal text-gray-500">de {{ number_format($business->plan?->max_messages_per_month ?? 0) }}</span>
            </p>
        </x-filament::section>
    </div>

    {{-- Planes --}}
    <div>
        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Planes</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">Precios mensuales en dólares. Sin contratos: paga mes a mes.</p>

        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ($plans as $plan)
                @php($current = $business->plan_id === $plan->id)
                <div @class([
                    'relative flex flex-col rounded-2xl bg-white p-6 ring-1 dark:bg-gray-900',
                    'ring-2 ring-primary-600' => $plan->is_featured,
                    'ring-gray-950/5 dark:ring-white/10' => ! $plan->is_featured,
                ])>
                    @if ($plan->is_featured)
                        <span class="absolute -top-3 left-6 rounded-full bg-primary-600 px-3 py-0.5 text-xs font-medium text-white">Más elegido</span>
                    @endif
                    <p class="font-semibold text-gray-950 dark:text-white">{{ $plan->name }}</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $plan->description }}</p>
                    <p class="mt-4 text-4xl font-semibold tracking-tight tabular-nums text-gray-950 dark:text-white">
                        {{ $plan->formattedPrice() }}<span class="text-base font-normal text-gray-500">/mes</span>
                    </p>
                    <ul class="mt-5 space-y-2 text-sm text-gray-700 dark:text-gray-300">
                        <li class="flex gap-2"><x-filament::icon icon="heroicon-m-check" class="size-5 shrink-0 text-primary-600" /> Hasta {{ $plan->max_staff }} {{ $plan->max_staff === 1 ? 'profesional' : 'profesionales' }}</li>
                        <li class="flex gap-2"><x-filament::icon icon="heroicon-m-check" class="size-5 shrink-0 text-primary-600" /> {{ number_format($plan->max_messages_per_month) }} mensajes de WhatsApp al mes</li>
                        @foreach ($plan->features ?? [] as $feature)
                            <li class="flex gap-2"><x-filament::icon icon="heroicon-m-check" class="size-5 shrink-0 text-primary-600" /> {{ $feature }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-auto pt-6">
                        @if ($current)
                            <x-filament::button color="gray" disabled class="w-full">Su plan actual</x-filament::button>
                        @else
                            <x-filament::button tag="a" target="_blank" class="w-full"
                                :href="'https://wa.me/'.$supportWhatsapp.'?text='.rawurlencode('Hola, quiero el plan '.$plan->name.' para '.$business->name.' ('.$business->slug.').')"
                                :color="$plan->is_featured ? 'primary' : 'gray'">
                                Elegir {{ $plan->name }}
                            </x-filament::button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <x-filament::section heading="¿Cómo pagar?" icon="heroicon-o-banknotes">
        <p class="text-sm text-gray-700 dark:text-gray-300">{{ $paymentInstructions }}</p>
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Al confirmar su pago, activamos su plan el mismo día. Si su suscripción vence, tiene {{ config('saas.grace_days') }} días de gracia y nunca borramos su información.</p>
    </x-filament::section>

    <x-filament::section heading="Historial de pagos">
        @if ($payments->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">Todavía no hay pagos registrados.</p>
        @else
            <div class="-mx-2 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-2 py-2 font-medium">Período</th>
                            <th class="px-2 py-2 font-medium">Plan</th>
                            <th class="px-2 py-2 font-medium">Método</th>
                            <th class="px-2 py-2 text-right font-medium">Monto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="px-2 py-2 tabular-nums">{{ $payment->period_start->format('d/m/Y') }} – {{ $payment->period_end->format('d/m/Y') }}</td>
                                <td class="px-2 py-2">{{ $payment->plan?->name }}</td>
                                <td class="px-2 py-2">{{ $payment->method->getLabel() }}</td>
                                <td class="px-2 py-2 text-right tabular-nums">${{ number_format($payment->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
