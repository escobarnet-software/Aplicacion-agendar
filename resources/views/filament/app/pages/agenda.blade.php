<x-filament-panels::page>
    @php($staff = $this->getStaffOptions())

    @if (count($staff) > 1)
        <div class="-mb-2 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Filtrar por profesional">
            <button type="button" wire:click="$set('staffFilter', null)"
                @class([
                    'shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 transition',
                    'bg-primary-600 text-white ring-primary-600' => $staffFilter === null,
                    'bg-white text-gray-700 ring-gray-200 hover:bg-gray-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10' => $staffFilter !== null,
                ])>
                Todos
            </button>
            @foreach ($staff as $member)
                <button type="button" wire:click="$set('staffFilter', {{ $member->id }})"
                    @class([
                        'flex shrink-0 items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 transition',
                        'bg-gray-900 text-white ring-gray-900 dark:bg-white dark:text-gray-900' => $staffFilter === $member->id,
                        'bg-white text-gray-700 ring-gray-200 hover:bg-gray-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10' => $staffFilter !== $member->id,
                    ])>
                    <span class="size-2.5 rounded-full" style="background-color: {{ $member->color }}"></span>
                    {{ $member->name }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="rounded-2xl bg-white p-2 shadow-xs ring-1 ring-gray-950/5 sm:p-4 dark:bg-gray-900 dark:ring-white/10">
        @livewire($this->getCalendarWidget(), ['staffFilter' => $staffFilter], key('agenda-'.($staffFilter ?? 'all')))
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        Toque un espacio vacío para crear una cita. Arrastre una cita para moverla: el sistema valida horarios y choques.
        <span class="ms-2 inline-flex items-center gap-1">✓ confirmada</span>
        <span class="ms-2 inline-flex items-center gap-1">● atendida</span>
        <span class="ms-2 inline-flex items-center gap-1">✕ no asistió</span>
    </p>
</x-filament-panels::page>
