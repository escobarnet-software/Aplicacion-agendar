@php
    $account = $this->getAccount();
    $usage = $this->getUsage();
    $percent = $usage['limit'] > 0 ? min(100, round($usage['used'] / $usage['limit'] * 100)) : 0;
    $webhook = $this->getWebhookInfo();
@endphp

<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Estado --}}
            <x-filament::section>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        @if ($account?->isConnected())
                            <span class="flex size-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10">
                                <x-filament::icon icon="heroicon-s-check-circle" class="size-6" />
                            </span>
                            <div>
                                <p class="font-semibold text-gray-950 dark:text-white">Conectado</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $account->display_phone }} · verificado {{ $account->verified_at?->diffForHumans() }}</p>
                            </div>
                        @elseif ($account)
                            <span class="flex size-10 items-center justify-center rounded-full bg-rose-50 text-rose-600 dark:bg-rose-500/10">
                                <x-filament::icon icon="heroicon-s-exclamation-triangle" class="size-6" />
                            </span>
                            <div>
                                <p class="font-semibold text-gray-950 dark:text-white">Hay un problema con la conexión</p>
                                <p class="text-sm text-rose-600 dark:text-rose-400">{{ $account->last_error }}</p>
                            </div>
                        @else
                            <span class="flex size-10 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-white/5">
                                <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="size-6" />
                            </span>
                            <div>
                                <p class="font-semibold text-gray-950 dark:text-white">Aún no ha conectado su número</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Sus citas funcionan igual; solo faltan los mensajes automáticos.</p>
                            </div>
                        @endif
                    </div>
                    {{ $this->disconnectAction }}
                </div>
            </x-filament::section>

            <form wire:submit="connect" class="space-y-4">
                {{ $this->form }}
                <div class="flex justify-end">
                    <x-filament::button type="submit" icon="heroicon-m-link">
                        Verificar y conectar
                    </x-filament::button>
                </div>
            </form>

            <x-filament::section collapsible collapsed heading="Plantillas que debe aprobar en Meta" description="Créelas en WhatsApp Manager → Plantillas de mensajes, categoría «Utilidad», idioma Español.">
                <div class="space-y-5 text-sm">
                    <div>
                        <p class="font-semibold text-gray-950 dark:text-white">1. <code class="rounded bg-gray-100 px-1.5 py-0.5 dark:bg-white/10">confirmacion_reserva</code></p>
                        <p class="mt-1 rounded-xl bg-gray-50 p-3 text-gray-700 dark:bg-white/5 dark:text-gray-300">Hola @{{1}}, su cita en @{{2}} quedó reservada para el @{{3}} a las @{{4}} (@{{5}}). Si necesita cancelar o cambiar la hora, toque el botón.</p>
                        <p class="mt-1 text-gray-500">Botón «Visitar sitio web» con URL dinámica: <code>{{ rtrim(route('appointment.manage', ['token' => 'x']), 'x') }}@{{1}}</code> · texto: «Gestionar mi cita»</p>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-950 dark:text-white">2. <code class="rounded bg-gray-100 px-1.5 py-0.5 dark:bg-white/10">recordatorio_24h</code></p>
                        <p class="mt-1 rounded-xl bg-gray-50 p-3 text-gray-700 dark:bg-white/5 dark:text-gray-300">Hola @{{1}}, le recordamos su cita en @{{2}} el @{{3}} a las @{{4}} con @{{5}}. ¿Nos confirma su asistencia?</p>
                        <p class="mt-1 text-gray-500">Dos botones de respuesta rápida, en este orden: «Confirmar» y «Cancelar».</p>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-950 dark:text-white">3. <code class="rounded bg-gray-100 px-1.5 py-0.5 dark:bg-white/10">recordatorio_2h</code></p>
                        <p class="mt-1 rounded-xl bg-gray-50 p-3 text-gray-700 dark:bg-white/5 dark:text-gray-300">Hola @{{1}}, su cita en @{{2}} es hoy a las @{{3}}. Le esperamos en @{{4}}.</p>
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section collapsible collapsed heading="Si usa su propia app de Meta" description="Configure el webhook para recibir las respuestas de los botones.">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">URL de devolución de llamada</dt>
                        <dd class="mt-1 break-all font-mono text-gray-950 dark:text-white">{{ $webhook['url'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Token de verificación</dt>
                        <dd class="mt-1 break-all font-mono text-gray-950 dark:text-white">{{ $webhook['token'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Campos a suscribir</dt>
                        <dd class="mt-1 font-mono text-gray-950 dark:text-white">messages</dd>
                    </div>
                </dl>
            </x-filament::section>
        </div>

        <div class="space-y-6">
            <x-filament::section heading="Mensajes de este mes">
                <p class="text-3xl font-semibold tabular-nums text-gray-950 dark:text-white">
                    {{ number_format($usage['used']) }}
                    <span class="text-base font-normal text-gray-500">de {{ number_format($usage['limit']) }}</span>
                </p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                    <div @class([
                        'h-full rounded-full',
                        'bg-primary-600' => $percent < 80,
                        'bg-amber-500' => $percent >= 80 && $percent < 100,
                        'bg-rose-600' => $percent >= 100,
                    ]) style="width: {{ $percent }}%"></div>
                </div>
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                    Al llegar al límite, las citas se siguen guardando pero se pausan los recordatorios hasta el próximo mes.
                </p>
            </x-filament::section>

            <x-filament::section heading="¿Cómo funciona?">
                <ol class="list-decimal space-y-2 ps-4 text-sm text-gray-600 dark:text-gray-300">
                    <li>Al reservar, el cliente recibe la confirmación con un enlace para cancelar o cambiar la hora.</li>
                    <li>Un día antes le llega un recordatorio con botones <strong>Confirmar</strong> y <strong>Cancelar</strong>.</li>
                    <li>Su respuesta actualiza la agenda sola. Si cancela, ese espacio se libera para otra persona.</li>
                </ol>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
