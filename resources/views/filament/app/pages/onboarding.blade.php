<x-filament-panels::page>
    @if ($completed)
        @php($url = filament()->getTenant()->publicUrl())
        <div class="mx-auto w-full max-w-2xl">
            <x-filament::section>
                <div class="flex flex-col items-center gap-6 py-4 text-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10">
                        <x-filament::icon icon="heroicon-s-check-circle" class="size-8" />
                    </span>
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">Su página de reservas está lista</h2>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">Compártala en su WhatsApp, Instagram y Facebook. Imprima el código QR y póngalo en recepción.</p>
                    </div>

                    <div class="rounded-2xl bg-white p-4 ring-1 ring-gray-950/5" aria-label="Código QR de su página de reservas">
                        {!! $this->getQrSvg() !!}
                    </div>

                    <div x-data="{ copied: false }" class="flex w-full flex-col items-stretch gap-2 sm:flex-row">
                        <input type="text" readonly value="{{ $url }}" aria-label="Enlace de reservas"
                            class="min-w-0 flex-1 rounded-xl border-0 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-white dark:ring-white/10" />
                        <x-filament::button color="gray" icon="heroicon-m-clipboard"
                            x-on:click="navigator.clipboard.writeText('{{ $url }}'); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-text="copied ? '¡Copiado!' : 'Copiar enlace'">Copiar enlace</span>
                        </x-filament::button>
                    </div>

                    <div class="flex flex-wrap justify-center gap-3">
                        <x-filament::button tag="a" :href="'https://wa.me/?text='.rawurlencode('Reserve su cita en línea: '.$url)" target="_blank" color="success" icon="heroicon-m-share">
                            Compartir por WhatsApp
                        </x-filament::button>
                        <x-filament::button tag="a" :href="\App\Filament\App\Pages\WhatsappConnection::getUrl()" color="gray" icon="heroicon-m-chat-bubble-left-right">
                            Conectar mis recordatorios
                        </x-filament::button>
                        <x-filament::button tag="a" :href="\App\Filament\App\Pages\Agenda::getUrl()" icon="heroicon-m-calendar">
                            Ir a mi agenda
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        </div>
    @else
        <div class="mx-auto w-full max-w-4xl space-y-4">
            <form wire:submit="finish">
                {{ $this->form }}
            </form>
            <div class="text-center">
                <button type="button" wire:click="skip" class="text-sm text-gray-500 underline-offset-4 hover:underline dark:text-gray-400">
                    Omitir por ahora y configurarlo después
                </button>
            </div>
        </div>
    @endif
</x-filament-panels::page>
