<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Demanda: qué días y horas le piden más</x-slot>
        <x-slot name="description">Citas solicitadas y días buscados en su página de reservas.</x-slot>
        <x-slot name="afterHeader">
            <div class="flex flex-wrap items-center gap-2">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="days" aria-label="Período">
                        <option value="30">Últimos 30 días</option>
                        <option value="90">Últimos 90 días</option>
                        <option value="365">Último año</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                {{ $this->customReportAction }}
            </div>
        </x-slot>

        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <dt class="text-sm text-gray-500 dark:text-gray-400">Día con más citas</dt>
                <dd class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ $summary['busiest_day'] ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <dt class="text-sm text-gray-500 dark:text-gray-400">Hora pico</dt>
                <dd class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ $summary['peak_hour'] ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <dt class="text-sm text-gray-500 dark:text-gray-400">Día más tranquilo</dt>
                <dd class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ $summary['quietest_day'] ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <dt class="text-sm text-gray-500 dark:text-gray-400">Búsquedas en línea</dt>
                <dd class="mt-1 text-xl font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($summary['searches']) }}</dd>
            </div>
        </dl>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            {{-- Por día --}}
            <div>
                <h3 class="text-sm font-medium text-gray-950 dark:text-white">Por día de la semana</h3>
                @php($maxDay = max(1, collect($byDay)->max('requested')))
                <ul class="mt-3 space-y-2">
                    @foreach ($byDay as $d)
                        <li class="grid grid-cols-[84px_1fr_auto] items-center gap-3 text-sm">
                            <span class="text-gray-600 dark:text-gray-300">{{ $d['day'] }}</span>
                            <span class="h-2.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <span class="block h-full rounded-full bg-primary-600" style="width: {{ round($d['requested'] / $maxDay * 100) }}%"></span>
                            </span>
                            <span class="w-24 text-right tabular-nums text-gray-950 dark:text-white">{{ $d['requested'] }} <span class="text-gray-500">· {{ $d['searched'] }} 🔍</span></span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Citas solicitadas · veces que buscaron ese día en línea.</p>
            </div>

            {{-- Mapa de calor --}}
            <div class="xl:col-span-2">
                <h3 class="text-sm font-medium text-gray-950 dark:text-white">Mapa de calor: día × hora</h3>
                @if (empty($heat['rows']))
                    <p class="mt-3 text-sm text-gray-500">Todavía no hay citas en este período.</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full border-separate border-spacing-1 text-xs" aria-label="Citas por día y hora">
                            <thead>
                                <tr>
                                    <th class="w-20"></th>
                                    @foreach ($heat['hours'] as $h)
                                        <th class="whitespace-nowrap px-1 font-normal text-gray-500">{{ \Illuminate\Support\Str::before($h, ':') }}{{ str_contains($h, 'p. m.') ? 'p' : 'a' }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($heat['rows'] as $row)
                                    <tr>
                                        <th class="pr-2 text-left font-normal text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($row['day'], 3, '') }}</th>
                                        @foreach ($row['cells'] as $i => $v)
                                            @php($a = $heat['max'] > 0 ? $v / $heat['max'] : 0)
                                            <td class="h-7 min-w-7 rounded text-center tabular-nums {{ $a > 0.55 ? 'text-white' : 'text-gray-700 dark:text-gray-200' }}"
                                                style="background: {{ $v ? 'rgba(37, 99, 235, '.(0.12 + $a * 0.88).')' : 'rgba(148, 163, 184, .12)' }}"
                                                title="{{ $row['day'] }} {{ $heat['hours'][$i] }}: {{ $v }} citas">{{ $v ?: '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if (! empty($top))
                    <h3 class="mt-5 text-sm font-medium text-gray-950 dark:text-white">Fechas más buscadas en línea</h3>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($top as $t)
                            <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">
                                {{ ucfirst($t['date']->locale('es')->translatedFormat('D j M')) }} · {{ $t['searches'] }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
