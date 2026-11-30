<x-filament-widgets::widget>
    <div class="relative overflow-hidden rounded-2xl bg-primary-600 p-6 text-white shadow-sm sm:p-8 dark:bg-primary-500/20 dark:ring-1 dark:ring-primary-400/30">
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-sm font-medium text-white/80">{{ now('America/El_Salvador')->translatedFormat('F Y') }}</p>
                <p class="mt-2 text-2xl font-semibold leading-snug tracking-tight sm:text-3xl">
                    Este mes {{ config('saas.name') }} le ayudó a recuperar
                    <span class="tabular-nums">{{ $recovered['count'] }}</span> {{ $recovered['count'] === 1 ? 'cita' : 'citas' }}
                    <span class="whitespace-nowrap">(≈ ${{ number_format($recovered['value'], 0) }})</span>
                </p>
                <p class="mt-3 text-sm leading-relaxed text-white/85">
                    @if ($recovered['method'] === 'comparacion')
                        Con recordatorio, sus clientes faltan un {{ number_format(($recovered['rate_with'] ?? 0) * 100, 1) }} %; sin recordatorio faltaban un {{ number_format(($recovered['rate_without'] ?? 0) * 100, 1) }} %. La diferencia, aplicada a sus citas del mes, son las citas que sí llegaron.
                    @else
                        Son las citas que sus clientes cancelaron por WhatsApp con tiempo, en lugar de dejar la silla vacía. Con más historial, compararemos su inasistencia con y sin recordatorio.
                    @endif
                </p>
            </div>
            <dl class="grid shrink-0 grid-cols-2 gap-6 text-white">
                <div>
                    <dt class="text-sm text-white/80">Confirmadas por WhatsApp</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $summary['confirmed_by_whatsapp'] }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-white/80">Citas del mes</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $summary['total'] }}</dd>
                </div>
            </dl>
        </div>
    </div>
</x-filament-widgets::widget>
