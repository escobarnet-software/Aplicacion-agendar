@php
    use App\Support\Phone;
    $business = $this->business;
    $tz = $business->timezone;
    $mode = $business->mode();
    $isTables = $mode === \App\Enums\BookingMode::Tables;
    $isSpaces = $mode === \App\Enums\BookingMode::Spaces;
    $steps = match (true) {
        $isTables => array_merge(['party' => 'Personas'], $this->services->count() > 1 ? ['service' => 'Tipo'] : [], ['time' => 'Día y hora', 'details' => 'Sus datos']),
        $isSpaces => ['service' => 'Tarifa', 'staff' => 'Espacio', 'time' => 'Día y hora', 'details' => 'Sus datos'],
        default => ['service' => 'Servicio', 'staff' => 'Profesional', 'time' => 'Día y hora', 'details' => 'Sus datos'],
    };
    $firstStep = array_key_first($steps);
    $anyLabel = $isSpaces ? 'Cualquier espacio' : 'Cualquier profesional';
    $stepIndex = array_search($step, array_keys($steps), true);
    $fmtTime = fn (string $hhmm) => \Carbon\CarbonImmutable::createFromFormat('H:i', $hhmm)->format('g:i').' '.((int) substr($hhmm, 0, 2) < 12 ? 'a. m.' : 'p. m.');
@endphp

<div class="mx-auto flex min-h-svh w-full max-w-xl flex-col px-4 pb-10 pt-6 sm:pt-10">
    @if (session('from_client_app'))
        <a href="{{ route('client.search') }}" class="press -ml-2 -mt-2 mb-3 inline-flex h-11 items-center gap-1 self-start rounded-lg px-2 text-[15px] font-medium text-slate-600 hover:text-ink">
            <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3.5 5.5 8l4.5 4.5"/></svg>
            Volver a la app
        </a>
    @endif

    {{-- Encabezado del negocio --}}
    <header class="flex items-center gap-3.5">
        @if ($business->logoUrl())
            <img src="{{ $business->logoUrl() }}" alt="Logo de {{ $business->name }}" class="size-14 shrink-0 rounded-2xl object-cover ring-1 ring-black/5">
        @else
            <span class="brand-bg flex size-14 shrink-0 items-center justify-center rounded-2xl text-lg font-semibold" aria-hidden="true">{{ $business->initials() }}</span>
        @endif
        <div class="min-w-0">
            <h1 class="truncate text-[26px] leading-tight font-semibold tracking-tight">{{ $business->name }}</h1>
            <p class="truncate text-sm text-slate-600">
                {{ $business->type?->getLabel() }}@if ($business->municipality) · {{ $business->municipality }}@endif
            </p>
        </div>
    </header>

    @if (! $this->isOpen() && $step !== 'done')
        <div class="enter mt-8 rounded-3xl bg-white p-8 text-center ring-1 ring-black/5">
            <p class="text-xl font-semibold">Las reservas en línea están pausadas</p>
            <p class="mt-2 text-slate-600">Escríbanos por WhatsApp y con gusto le damos una cita.</p>
            @if ($business->phone)
                <a href="https://wa.me/{{ Phone::forWhatsapp($business->phone) }}" class="press brand-bg mt-6 inline-flex h-12 items-center justify-center rounded-xl px-6 font-medium">Escribir por WhatsApp</a>
            @endif
        </div>
    @elseif ($step === 'done' && $this->booked)
        @php($a = $this->booked)
        <section class="enter mt-8 rounded-3xl bg-white p-6 ring-1 ring-black/5 sm:p-8" aria-live="polite">
            <span class="flex size-12 items-center justify-center rounded-full bg-amber-50 text-amber-600" aria-hidden="true">
                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <h2 class="mt-5 text-2xl font-semibold tracking-tight">Solicitud enviada</h2>
            <p class="mt-2 text-slate-600">{{ $business->name }} recibió su solicitud. <strong class="font-medium text-ink">Todavía no es una cita confirmada:</strong> el negocio la revisará y la confirmará.</p>
            <ol class="mt-5 grid gap-2.5 text-[15px] text-slate-700">
                <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[13px] font-semibold text-emerald-800">1</span>Usted envió la solicitud (listo).</li>
                <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-[13px] font-semibold text-amber-900">2</span>El negocio la confirma. @if ($a->customer->hasWhatsappConsent()) Le avisamos por WhatsApp al {{ Phone::display($a->customer->phone) }}. @else Revise el estado en «Mis citas». @endif</li>
                <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[13px] font-semibold text-slate-700">3</span>Un día antes le recordamos su cita.</li>
            </ol>
            <div class="mt-5"><x-client-status :status="$a->status" /></div>
            <dl class="mt-6 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4">
                @if ($a->party_size)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Personas</dt><dd class="text-right font-medium">{{ $a->party_size }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">{{ $mode->offeringLabel() }}</dt><dd class="text-right font-medium">{{ $a->service->name }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">{{ $isTables ? 'Mesa' : ($isSpaces ? 'Espacio' : 'Con') }}</dt><dd class="text-right font-medium">{{ $a->staff->name }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Cuándo</dt><dd class="text-right font-medium first-letter:uppercase">{{ $a->localStart()->translatedFormat('l j \d\e F') }}, {{ $fmtTime($a->localStart()->format('H:i')) }}</dd></div>
                @if ($business->address)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Dónde</dt><dd class="text-right font-medium">{{ $business->address }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Precio</dt><dd class="text-right font-medium tabular-nums">${{ number_format($a->price, 2) }}</dd></div>
            </dl>
            <a href="{{ $a->manageUrl() }}" class="press brand-bg mt-6 flex h-12 items-center justify-center rounded-xl font-medium">Ver mi solicitud</a>
            <a href="{{ route('client.appointments') }}" class="press mt-3 flex h-12 items-center justify-center rounded-xl font-medium text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">Ir a mis citas</a>
            <a href="{{ route('booking.show', $business->slug) }}" class="press mt-3 flex h-12 items-center justify-center rounded-xl font-medium text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">Reservar otra cita</a>
        </section>
    @else
        @if ($business->setting('booking_message') && $step === 'service')
            <p class="mt-6 rounded-2xl px-4 py-3 text-[15px] leading-relaxed text-slate-700" style="background: var(--brand-soft)">{{ $business->setting('booking_message') }}</p>
        @endif

        {{-- Progreso --}}
        <nav class="mt-6" aria-label="Pasos de la reserva">
            <ol class="grid gap-1.5" style="grid-template-columns: repeat({{ count($steps) }}, minmax(0, 1fr))">
                @foreach ($steps as $key => $label)
                    @php($i = $loop->index)
                    <li class="min-w-0">
                        <span @class(['block h-1.5 rounded-full transition-colors duration-300', 'brand-bg' => $i <= $stepIndex, 'bg-slate-200' => $i > $stepIndex])></span>
                        <span @class(['mt-1.5 block truncate text-[13px]', 'font-medium text-ink' => $i === $stepIndex, 'text-slate-600' => $i !== $stepIndex]) @if ($i === $stepIndex) aria-current="step" @endif>{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </nav>

        <main class="mt-6 flex-1" wire:key="step-{{ $step }}">
            @if ($step !== $firstStep)
                <button type="button" wire:click="back" class="press -ml-2 mb-3 inline-flex h-11 items-center gap-1 rounded-lg px-2 text-[15px] text-slate-600 hover:text-ink">
                    <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3.5 5.5 8l4.5 4.5"/></svg>
                    Volver
                </button>
            @endif

            {{-- 0. Personas (restaurantes) --}}
            @if ($step === 'party')
                <h2 class="enter text-xl font-semibold">¿Cuántas personas van?</h2>
                <p class="enter text-sm text-slate-600">Le apartamos una mesa donde quepan todos.</p>
                <div class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-5">
                    @foreach (range(1, (int) $business->setting('max_party_size', 10)) as $n)
                        <button type="button" wire:click="selectParty({{ $n }})" class="press enter flex h-16 flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white hover:border-slate-300" style="animation-delay: {{ min($loop->index, 8) * 20 }}ms">
                            <span class="text-xl font-semibold tabular-nums leading-none">{{ $n }}</span>
                            <span class="mt-1 text-[13px] text-slate-600">{{ $n === 1 ? 'persona' : 'personas' }}</span>
                        </button>
                    @endforeach
                </div>
                @if ($business->phone)
                    <p class="mt-4 text-sm text-slate-600">¿Son más de {{ (int) $business->setting('max_party_size', 10) }}? <a href="https://wa.me/{{ Phone::forWhatsapp($business->phone) }}?text={{ rawurlencode('Hola, quisiera reservar para un grupo grande.') }}" class="font-medium underline underline-offset-2">Escríbanos por WhatsApp</a>.</p>
                @endif
            @endif

            {{-- 1. Servicio --}}
            @if ($step === 'service')
                <h2 class="enter text-xl font-semibold">{{ match (true) { $isTables => '¿Qué tipo de reserva?', $isSpaces => '¿Qué desea reservar?', default => '¿Qué servicio necesita?' } }}</h2>
                <ul class="mt-3 grid gap-2.5">
                    @foreach ($this->services as $service)
                        <li class="enter" style="animation-delay: {{ min($loop->index, 6) * 30 }}ms">
                            <button type="button" wire:click="selectService({{ $service->id }})"
                                class="press hover-lift flex w-full items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 text-left">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium">{{ $service->name }}</span>
                                    @if ($service->description)
                                        <span class="mt-0.5 block text-sm leading-snug text-slate-600">{{ $service->description }}</span>
                                    @endif
                                    <span class="mt-1 block text-sm text-slate-600">{{ $service->formattedDuration() }}</span>
                                </span>
                                <span class="shrink-0 text-right font-semibold tabular-nums">{{ (float) $service->price > 0 ? $service->formattedPrice() : 'Consultar' }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- 2. Profesional --}}
            @if ($step === 'staff')
                <h2 class="enter text-xl font-semibold">{{ $isSpaces ? '¿Qué espacio prefiere?' : '¿Con quién desea su cita?' }}</h2>
                <p class="enter text-sm text-slate-600">{{ $this->service?->name }}</p>
                <ul class="mt-3 grid gap-2.5">
                    <li class="enter">
                        <button type="button" wire:click="selectStaff('any')" class="press hover-lift flex w-full items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 text-left">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-full" style="background: var(--brand-soft)" aria-hidden="true">
                                <svg class="brand-text size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="9" r="3"/><circle cx="16.5" cy="10" r="2.5"/><path d="M3.5 19c.8-3 3-4.5 5.5-4.5s4.7 1.5 5.5 4.5M14.5 15c2.6-.4 4.8.8 5.8 3.5"/></svg>
                            </span>
                            <span><span class="block font-medium">{{ $anyLabel }}</span><span class="block text-sm text-slate-600">Le mostramos más horarios</span></span>
                        </button>
                    </li>
                    @foreach ($this->staffOptions as $member)
                        <li class="enter" style="animation-delay: {{ min($loop->index + 1, 6) * 30 }}ms">
                            <button type="button" wire:click="selectStaff('{{ $member->id }}')" class="press hover-lift flex w-full items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 text-left">
                                <img src="{{ $member->photoUrl() ?? \App\Support\Avatar::dataUri($member->name, $member->color) }}" alt="" class="size-12 shrink-0 rounded-full object-cover">
                                <span><span class="block font-medium">{{ $member->name }}</span>@if ($member->specialty || $member->capacity)<span class="block text-sm text-slate-600">{{ collect([$member->specialty, $member->capacity ? 'hasta '.$member->capacity.' personas' : null])->filter()->implode(' · ') }}</span>@endif</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- 3. Día y hora --}}
            @if ($step === 'time')
                <h2 class="enter text-xl font-semibold">Elija el día y la hora</h2>
                <p class="enter text-sm text-slate-600">{{ $isTables ? 'Mesa para '.$partySize.' '.($partySize === 1 ? 'persona' : 'personas') : $this->service?->name.' · '.($this->staff?->name ?? $anyLabel) }}</p>

                @error('slot')
                    <p class="enter mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $message }}</p>
                @enderror

                @if (empty($this->days))
                    <div class="enter mt-4 rounded-2xl bg-white p-6 text-center ring-1 ring-black/5">
                        <p class="font-medium">No hay horarios disponibles en las próximas semanas</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $isTables ? 'Pruebe con menos personas o escríbanos por WhatsApp.' : 'Pruebe con otra opción o escríbanos por WhatsApp.' }}</p>
                    </div>
                @else
                    <div class="-mx-4 mt-4 overflow-x-auto px-4 [scrollbar-width:none]" role="group" aria-label="Días disponibles">
                        <div class="flex gap-2 pb-1">
                            @foreach ($this->days as $day => $count)
                                @php($d = \Carbon\CarbonImmutable::parse($day, $tz)->locale('es'))
                                <button type="button" wire:click="selectDate('{{ $day }}')" aria-pressed="{{ $date === $day ? 'true' : 'false' }}"
                                    @class([
                                        'press flex h-[72px] w-16 shrink-0 flex-col items-center justify-center rounded-2xl border text-center',
                                        'brand-bg border-transparent' => $date === $day,
                                        'border-slate-200 bg-white hover:border-slate-300' => $date !== $day,
                                    ])>
                                    <span class="text-[13px] capitalize opacity-80">{{ $d->isToday() ? 'hoy' : ($d->isTomorrow() ? 'mañ.' : $d->translatedFormat('D')) }}</span>
                                    <span class="text-xl font-semibold tabular-nums leading-tight">{{ $d->day }}</span>
                                    <span class="text-[13px] capitalize opacity-80">{{ $d->translatedFormat('M') }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5" wire:loading.class="opacity-50" wire:target="selectDate">
                        @php($slotsList = $this->timeSlots)
                        @php($groups = collect($slotsList)->groupBy(fn ($s) => (int) substr($s['time'], 0, 2) < 12 ? 'Mañana' : 'Tarde'))
                        @foreach ($groups as $label => $items)
                            <h3 class="mb-2 mt-4 text-sm font-medium text-slate-600 first:mt-0">{{ $label }}</h3>
                            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                                @foreach ($items as $s)
                                    <button type="button" wire:click="selectSlot('{{ $s['time'] }}')"
                                        class="press h-12 rounded-xl border border-slate-200 bg-white text-[15px] font-medium tabular-nums hover:border-slate-300">
                                        {{ $fmtTime($s['time']) }}
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- 4. Datos --}}
            @if ($step === 'details' && $chosenSlot)
                @php([$t] = explode('|', $chosenSlot))
                <h2 class="enter text-xl font-semibold">Sus datos</h2>
                <div class="enter mt-3 rounded-2xl p-4" style="background: var(--brand-soft)">
                    <p class="font-medium">{{ $isTables ? 'Mesa para '.$partySize.' '.($partySize === 1 ? 'persona' : 'personas') : $this->service?->name }}</p>
                    <p class="text-[15px] text-slate-700 first-letter:uppercase">{{ \Carbon\CarbonImmutable::parse($date, $tz)->locale('es')->translatedFormat('l j \d\e F') }}, {{ $fmtTime($t) }}</p>
                </div>

                @error('form')
                    <p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">{{ $message }}</p>
                @enderror

                @if ($this->client)
                    <div class="mt-5 flex items-center justify-between gap-3 rounded-2xl bg-white p-4 ring-1 ring-black/5">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $this->client->name }}</p>
                            <p class="text-sm text-slate-600">DUI {{ $this->client->maskedDui() }} · {{ Phone::display($this->client->phone) }}</p>
                        </div>
                        <button type="button" wire:click="logoutClient" class="press h-11 shrink-0 rounded-lg px-3 text-sm text-slate-600 hover:text-ink">No soy yo</button>
                    </div>

                    <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm leading-relaxed text-slate-700">Al enviar, el negocio recibe su solicitud y la confirma. Mientras tanto, el horario queda apartado para usted.</p>

                    <form wire:submit="book" class="mt-4 grid gap-4" novalidate>
                        @if ($isTables)
                            <fieldset>
                                <legend class="mb-1.5 text-sm font-medium">¿Es una ocasión especial? <span class="font-normal text-slate-600">(opcional)</span></legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['Cumpleaños', 'Aniversario', 'Negocios', 'Cita romántica', 'Otra'] as $o)
                                        <button type="button" wire:click="$set('occasion', '{{ $occasion === $o ? '' : $o }}')" aria-pressed="{{ $occasion === $o ? 'true' : 'false' }}"
                                            @class(['press h-10 rounded-full border px-4 text-sm', 'brand-bg border-transparent' => $occasion === $o, 'border-slate-200 bg-white' => $occasion !== $o])>{{ $o }}</button>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                        <div>
                            <label for="notes" class="mb-1.5 block text-sm font-medium">{{ $isTables ? 'Algo que debamos saber' : 'Comentario' }} <span class="font-normal text-slate-600">(opcional)</span></label>
                            <textarea id="notes" wire:model="notes" rows="2" class="field h-auto py-3" maxlength="300"></textarea>
                        </div>

                        <div class="absolute -left-[9999px] h-0 overflow-hidden" aria-hidden="true">
                            <label for="website">Sitio web</label>
                            <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                        </div>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl p-1">
                            <input type="checkbox" wire:model="consent" class="mt-0.5 size-5 shrink-0 rounded accent-[var(--brand)]">
                            <span class="text-sm leading-relaxed text-slate-700">Acepto que me avisen por WhatsApp cuando confirmen mi cita y me recuerden la hora. <a href="{{ route('legal.privacy') }}" target="_blank" class="underline underline-offset-2">Privacidad</a></span>
                        </label>

                        <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center gap-2 rounded-xl text-base font-medium disabled:opacity-60" wire:loading.attr="disabled" wire:target="book">
                            <span wire:loading.remove wire:target="book">Enviar solicitud de cita</span>
                            <span wire:loading wire:target="book">Enviando…</span>
                        </button>
                    </form>
                @else
                    <p class="mt-5 text-[15px] leading-relaxed text-slate-700">Para reservar necesita una cuenta con su DUI. Es una sola vez y le sirve para ver y cambiar sus citas en cualquier negocio.</p>

                    <div class="mt-4 grid grid-cols-2 rounded-xl bg-slate-100 p-1" role="tablist">
                        <button type="button" role="tab" aria-selected="{{ $authMode === 'register' ? 'true' : 'false' }}" wire:click="$set('authMode', 'register')"
                            @class(['press h-11 rounded-lg text-[15px] font-medium', 'bg-white shadow-sm' => $authMode === 'register', 'text-slate-600' => $authMode !== 'register'])>Crear cuenta</button>
                        <button type="button" role="tab" aria-selected="{{ $authMode === 'login' ? 'true' : 'false' }}" wire:click="$set('authMode', 'login')"
                            @class(['press h-11 rounded-lg text-[15px] font-medium', 'bg-white shadow-sm' => $authMode === 'login', 'text-slate-600' => $authMode !== 'login'])>Ya tengo cuenta</button>
                    </div>

                    @if ($authMode === 'register')
                        <form wire:submit="registerClient" class="mt-4 grid gap-4" novalidate>
                            @foreach ([
                                ['name', 'Nombre completo (como en su DUI)', 'text', 'name', null],
                                ['dui', 'DUI', 'text', 'off', '01234567-8'],
                                ['phone', 'WhatsApp', 'tel', 'tel-national', '7000 0000'],
                                ['email', 'Correo (opcional)', 'email', 'email', null],
                                ['password', 'Contraseña', 'password', 'new-password', null],
                                ['password_confirmation', 'Repita la contraseña', 'password', 'new-password', null],
                            ] as [$f, $label, $type, $auto, $ph])
                                <div>
                                    <label for="{{ $f }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                                    <input id="{{ $f }}" type="{{ $type }}" wire:model="{{ $f }}" autocomplete="{{ $auto }}" @if ($ph) placeholder="{{ $ph }}" @endif
                                        @if ($f === 'dui' || $f === 'phone') inputmode="numeric" @endif
                                        class="field" @error($f) aria-invalid="true" aria-describedby="{{ $f }}-error" @enderror>
                                    @error($f)<p id="{{ $f }}-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                                    @if ($f === 'password')<p class="mt-1.5 text-sm text-slate-600">Mínimo 8 caracteres, con letras y números.</p>@endif
                                </div>
                            @endforeach
                            <p class="text-sm leading-relaxed text-slate-600">Su DUI se guarda cifrado y solo lo ve el negocio donde reserva, para confirmar su identidad.</p>
                            <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center rounded-xl text-base font-medium" wire:loading.attr="disabled" wire:target="registerClient">Crear cuenta y continuar</button>
                        </form>
                    @else
                        <form wire:submit="loginClient" class="mt-4 grid gap-4" novalidate>
                            <div>
                                <label for="loginEmail" class="mb-1.5 block text-sm font-medium">Teléfono o DUI</label>
                                <input id="loginEmail" type="text" wire:model="loginEmail" autocomplete="username" inputmode="numeric" placeholder="7000-0000 o 01234567-8" class="field" @error('loginEmail') aria-invalid="true" aria-describedby="loginEmail-error" @enderror>
                                @error('loginEmail')<p id="loginEmail-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="loginPassword" class="mb-1.5 block text-sm font-medium">Contraseña</label>
                                <input id="loginPassword" type="password" wire:model="loginPassword" autocomplete="current-password" class="field">
                            </div>
                            <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center rounded-xl text-base font-medium" wire:loading.attr="disabled" wire:target="loginClient">Entrar y continuar</button>
                        </form>
                    @endif
                @endif
            @endif
        </main>
    @endif

    <p class="mt-8 text-center text-sm">
        @if ($this->client)
            <a href="{{ route('client.appointments') }}" class="font-medium underline underline-offset-2">Mis citas</a>
        @else
            <a href="{{ route('client.login') }}" class="font-medium underline underline-offset-2">Ver mis citas</a>
        @endif
    </p>
    <footer class="mt-4 text-center text-[13px] text-slate-600">
        Reservas con <a href="{{ route('home') }}" class="underline-offset-2 hover:underline">{{ config('saas.name') }}</a>
    </footer>
</div>
