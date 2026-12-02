<x-filament-panels::page>
    <form wire:submit="save" class="grid max-w-xl gap-6">
        {{ $this->form }}
        <div>
            <x-filament::button type="submit" size="lg">Guardar y continuar</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
