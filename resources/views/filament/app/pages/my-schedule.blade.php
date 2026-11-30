<x-filament-panels::page>
    <x-filament::section heading="Su horario actual">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $mode }}</p>
        <p class="mt-1 text-base font-medium text-gray-950 dark:text-white">{{ $current }}</p>
    </x-filament::section>

    <form wire:submit="submit" class="space-y-4">
        {{ $this->form }}
        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-m-paper-airplane">Enviar propuesta al dueño</x-filament::button>
        </div>
    </form>

    @if ($requests->isNotEmpty())
        <x-filament::section heading="Sus propuestas">
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($requests as $r)
                    <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                        <div>
                            <p class="text-sm text-gray-950 dark:text-white">{{ $r->summary() }}</p>
                            <p class="text-xs text-gray-500">{{ $r->created_at->timezone('America/El_Salvador')->format('d/m/Y g:i A') }}@if ($r->response) · {{ $r->response }}@endif</p>
                        </div>
                        <x-filament::badge :color="match ($r->status) { 'aprobado' => 'success', 'rechazado' => 'danger', default => 'warning' }">
                            {{ ucfirst($r->status) }}
                        </x-filament::badge>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-panels::page>
