@php
    use App\Enums\AppointmentStatus;
    $a = $this->appointment;
    $business = $a->business;
    $tz = $business->timezone;
    $fmtTime = fn (string $hhmm) => \Carbon\CarbonImmutable::createFromFormat('H:i', $hhmm)->format('g:i').' '.((int) substr($hhmm, 0, 2) < 12 ? 'a. m.' : 'p. m.');
    $canChange = $a->canBeChangedByCustomer();
    $mode = $business->mode();
    $isStay = $mode === \App\Enums\BookingMode::Stays;
@endphp

<div class="mx-auto flex min-h-svh w-full max-w-xl flex-col px-4 pb-10 pt-6 sm:pt-10">
    <header class="flex items-center gap-3.5">
        @if ($business->logoUrl())
            <img src="{{ $business->logoUrl() }}" alt="Logo de {{ $business->name }}" class="size-14 shrink-0 rounded-2xl object-cover ring-1 ring-black/5">
        @else
            <span class="brand-bg flex size-14 shrink-0 items-center justify-center rounded-2xl text-lg font-semibold" aria-hidden="true">{{ $business->initials() }}</span>
        @endif
        <div class="min-w-0">
            <p class="truncate text-[26px] leading-tight font-semibold tracking-tight">{{ $business->name }}</p>
            <p class="truncate text-sm text-slate-600">{{ $business->address ?? $business->municipality }}</p>
        </div>
    </header>

    <main class="mt-8 flex-1">
        @if ($notice)
            <p class="enter mb-4 rounded-2xl bg-emerald-50 px-4 py-3 text-[15px] text-emerald-900" role="status">{{ $notice }}</p>
        @endif

        <section class="rounded-3xl bg-white p-6 ring-1 ring-black/5">
            <div class="flex items-start justify-between gap-3">
                <h1 class="text-xl font-semibold tracking-tight">Hola, {{ \Illuminate\Support\Str::before(trim($a->customer->name), ' ') }}</h1>
            </div>
            <div class="mt-3"><x-client-status :status="$a->status" hint /></div>
            <dl class="mt-5 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4">
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">{{ $mode->offeringLabel() }}</dt><dd class="text-right font-medium">{{ $a->service->name }}</dd></div>
                @if ($a->party_size)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">{{ $isStay ? 'Huéspedes' : 'Personas' }}</dt><dd class="text-right font-medium">{{ $a->party_size }}</dd></div>
                @endif
                @if ($mode !== \App\Enums\BookingMode::Tables && ! $isStay)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">{{ $mode === \App\Enums\BookingMode::Spaces ? 'Espacio' : 'Con' }}</dt><dd class="text-right font-medium">{{ $a->staff->name }}</dd></div>
                @endif
                @if ($isStay)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Entrada</dt><dd class="text-right font-medium first-letter:uppercase">{{ $a->localStart()->translatedFormat('l j \d\e F') }}, {{ $fmtTime($a->localStart()->format('H:i')) }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Salida</dt><dd class="text-right font-medium first-letter:uppercase">{{ $a->ends_at->setTimezone($tz)->locale('es')->translatedFormat('l j \d\e F') }}, {{ $fmtTime($a->ends_at->setTimezone($tz)->format('H:i')) }}</dd></div>
                @else
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Cuándo</dt><dd class="text-right font-medium first-letter:uppercase">{{ $a->localStart()->translatedFormat('l j \d\e F') }}, {{ $fmtTime($a->localStart()->format('H:i')) }}</dd></div>
                @endif
                @if ((float) $a->price > 0)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">{{ $isStay ? 'Total ('.$a->nights().' '.($a->nights() === 1 ? 'noche' : 'noches').')' : 'Precio' }}</dt><dd class="text-right font-medium tabular-nums">${{ number_format($a->price, 2) }}</dd></div>
                @endif
            </dl>

            @if ($a->depositPending() && $a->status->isActive())
                @include('livewire.booking.partials.deposit-box', ['a' => $a])
                @if ($a->deposit_status !== 'reportado')
                    <form wire:submit="reportDeposit" class="mt-3 flex gap-2">
                        <label for="depositReference" class="sr-only">Número de comprobante</label>
                        <input id="depositReference" type="text" wire:model="depositReference" placeholder="N.º de comprobante" class="field min-w-0 flex-1" @error('depositReference') aria-invalid="true" @enderror>
                        <button type="submit" class="press brand-bg h-12 shrink-0 rounded-xl px-4 font-medium">Ya pagué</button>
                    </form>
                    @error('depositReference')<p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                @endif
            @endif

            @if ($a->status->isActive() && ! $rescheduling)
                <div class="mt-6 grid gap-3">
                    @if ($canChange)
                        @unless ($isStay)
                            <button type="button" wire:click="startReschedule" class="press flex h-12 items-center justify-center rounded-xl font-medium ring-1 ring-slate-200 hover:bg-slate-50">Cambiar la hora</button>
                        @endunless
                        <button type="button" wire:click="cancel" wire:confirm="¿Seguro que desea cancelar? El horario quedará libre para otra persona." class="press flex h-12 items-center justify-center rounded-xl font-medium text-rose-700 hover:bg-rose-50">{{ $a->status === AppointmentStatus::Pending ? 'Retirar mi solicitud' : 'Cancelar mi '.$mode->bookingNoun() }}</button>
                    @else
                        <p class="text-sm text-slate-600">Para cambios con menos de {{ $business->setting('cancellation_notice_hours', 4) }} horas de anticipación, escríbanos por WhatsApp.</p>
                    @endif
                </div>
            @elseif (! $a->status->isActive())
                <a href="{{ route('booking.show', $business->slug) }}" class="press brand-bg mt-6 flex h-12 items-center justify-center rounded-xl font-medium">Reservar una nueva cita</a>
            @endif
        </section>

        @if ($rescheduling)
            <section class="enter mt-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold">Elija el nuevo horario</h2>
                    <button type="button" wire:click="$set('rescheduling', false)" class="press h-11 rounded-lg px-3 text-[15px] text-slate-600 hover:text-ink">Cancelar</button>
                </div>
                @error('slot')<p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $message }}</p>@enderror

                @if (empty($this->days))
                    <p class="mt-4 rounded-2xl bg-white p-6 text-center text-slate-600 ring-1 ring-black/5">No hay horarios libres en las próximas semanas.</p>
                @else
                    <div class="-mx-4 mt-4 overflow-x-auto px-4 [scrollbar-width:none]" role="group" aria-label="Días disponibles">
                        <div class="flex gap-2 pb-1">
                            @foreach ($this->days as $day => $count)
                                @php($d = \Carbon\CarbonImmutable::parse($day, $tz)->locale('es'))
                                <button type="button" wire:click="selectDate('{{ $day }}')" aria-pressed="{{ $date === $day ? 'true' : 'false' }}"
                                    @class(['press flex h-[72px] w-16 shrink-0 flex-col items-center justify-center rounded-2xl border', 'brand-bg border-transparent' => $date === $day, 'border-slate-200 bg-white' => $date !== $day])>
                                    <span class="text-[13px] capitalize opacity-80">{{ $d->translatedFormat('D') }}</span>
                                    <span class="text-xl font-semibold tabular-nums leading-tight">{{ $d->day }}</span>
                                    <span class="text-[13px] capitalize opacity-80">{{ $d->translatedFormat('M') }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-4">
                        @foreach ($this->timeSlots as $s)
                            <button type="button" wire:click="reschedule('{{ $s['time'] }}')" class="press h-12 rounded-xl border border-slate-200 bg-white text-[15px] font-medium tabular-nums hover:border-slate-300">{{ $fmtTime($s['time']) }}</button>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </main>

    <footer class="mt-10 text-center text-[13px] text-slate-600">
        Reservas con <a href="{{ route('home') }}" class="hover:underline">{{ config('saas.name') }}</a>
    </footer>
</div>
