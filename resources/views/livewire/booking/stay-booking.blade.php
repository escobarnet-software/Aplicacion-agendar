@php
    use App\Support\Phone;
    $business = $this->business;
    $tz = $business->timezone;
    $money = fn ($v) => '$'.number_format((float) $v, 2);
    $fmtDate = fn ($d) => \Carbon\CarbonImmutable::parse($d, $tz)->locale('es')->translatedFormat('D j \d\e M');
    $steps = ['dates' => 'Fechas', 'room' => 'Habitación', 'details' => 'Sus datos'];
    $stepIndex = array_search($step, array_keys($steps), true);
    $nights = $this->nights();
@endphp

<div class="mx-auto flex min-h-svh w-full max-w-xl flex-col px-4 pb-10 pt-6 sm:pt-10">
    @include('livewire.booking.partials.business-header')

    @if ($step === 'done' && $this->booked)
        @php($a = $this->booked)
        <section class="enter mt-8 rounded-3xl bg-white p-6 ring-1 ring-black/5 sm:p-8" aria-live="polite">
            <h2 class="text-2xl font-semibold tracking-tight">Solicitud enviada</h2>
            <p class="mt-2 text-slate-600">{{ $business->name }} recibió su solicitud. <strong class="font-medium text-ink">Todavía no está confirmada:</strong> el hotel la revisa y le avisamos por WhatsApp.</p>
            <div class="mt-4"><x-client-status :status="$a->status" /></div>
            <dl class="mt-6 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4">
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Habitación</dt><dd class="text-right font-medium">{{ $a->service->name }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Entrada</dt><dd class="text-right font-medium first-letter:uppercase">{{ $a->localStart()->locale('es')->translatedFormat('l j \d\e F, g:i A') }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Salida</dt><dd class="text-right font-medium first-letter:uppercase">{{ $a->ends_at->setTimezone($tz)->locale('es')->translatedFormat('l j \d\e F, g:i A') }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Huéspedes</dt><dd class="text-right font-medium">{{ $a->party_size }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-600">Total ({{ $a->nights() }} {{ $a->nights() === 1 ? 'noche' : 'noches' }})</dt><dd class="text-right font-semibold tabular-nums">{{ $money($a->price) }}</dd></div>
            </dl>
            @include('livewire.booking.partials.deposit-box', ['a' => $a])
            <a href="{{ $a->manageUrl() }}" class="press brand-bg mt-6 flex h-12 items-center justify-center rounded-xl font-medium">Ver mi solicitud</a>
            <a href="{{ route('client.appointments') }}" class="press mt-3 flex h-12 items-center justify-center rounded-xl font-medium text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">Ir a mis reservas</a>
        </section>
    @else
        <nav class="mt-6" aria-label="Pasos de la reserva">
            <ol class="grid grid-cols-3 gap-1.5">
                @foreach ($steps as $key => $label)
                    @php($i = $loop->index)
                    <li class="min-w-0">
                        <span @class(['block h-1.5 rounded-full transition-colors duration-300', 'brand-bg' => $i <= $stepIndex, 'bg-slate-200' => $i > $stepIndex])></span>
                        <span @class(['mt-1.5 block truncate text-[13px]', 'font-medium text-ink' => $i === $stepIndex, 'text-slate-600' => $i !== $stepIndex]) @if ($i === $stepIndex) aria-current="step" @endif>{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </nav>

        <main class="mt-6 flex-1" wire:key="stay-{{ $step }}">
            @if ($step !== 'dates')
                <button type="button" wire:click="back" class="press -ml-2 mb-3 inline-flex h-11 items-center gap-1 rounded-lg px-2 text-[15px] text-slate-600 hover:text-ink">
                    <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3.5 5.5 8l4.5 4.5"/></svg>
                    Volver
                </button>
            @endif

            @if ($step === 'dates')
                <h2 class="enter text-xl font-semibold">¿Cuándo llega y cuándo se va?</h2>
                @php($h12 = fn ($t) => \Carbon\CarbonImmutable::createFromFormat('H:i', substr($t, 0, 5))->format('g:i').' '.((int) substr($t, 0, 2) < 12 ? 'a. m.' : 'p. m.'))
                <p class="enter text-sm text-slate-600">Entrada desde las {{ $h12($business->setting('checkin_time')) }} · salida hasta las {{ $h12($business->setting('checkout_time')) }}.</p>
                <form wire:submit="search" class="enter mt-4 grid gap-4 rounded-2xl bg-white p-4 ring-1 ring-black/5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="checkin" class="mb-1.5 block text-sm font-medium">Entrada</label>
                            <input id="checkin" type="date" wire:model.live="checkin" min="{{ now($tz)->toDateString() }}" class="field">
                        </div>
                        <div>
                            <label for="checkout" class="mb-1.5 block text-sm font-medium">Salida</label>
                            <input id="checkout" type="date" wire:model.live="checkout" min="{{ $checkin }}" class="field">
                        </div>
                    </div>
                    <div>
                        <label for="guests" class="mb-1.5 block text-sm font-medium">Huéspedes</label>
                        <select id="guests" wire:model="guests" class="field">
                            @foreach (range(1, $this->maxGuests()) as $g)
                                <option value="{{ $g }}">{{ $g }} {{ $g === 1 ? 'persona' : 'personas' }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('dates')<p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $message }}</p>@enderror
                    @if ($nights > 0)
                        <p class="text-sm text-slate-600">{{ $nights }} {{ $nights === 1 ? 'noche' : 'noches' }}</p>
                    @endif
                    <button type="submit" class="press brand-bg flex h-12 items-center justify-center rounded-xl font-medium">Ver habitaciones disponibles</button>
                </form>
            @endif

            @if ($step === 'room')
                <h2 class="enter text-xl font-semibold">Habitaciones disponibles</h2>
                <p class="enter text-sm text-slate-600 first-letter:uppercase">{{ $fmtDate($checkin) }} → {{ $fmtDate($checkout) }} · {{ $nights }} {{ $nights === 1 ? 'noche' : 'noches' }} · {{ $guests }} {{ $guests === 1 ? 'persona' : 'personas' }}</p>
                @error('form')<p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $message }}</p>@enderror
                @forelse ($this->options as $o)
                    <button type="button" wire:click="selectRoomType({{ $o['service']->id }})" class="press hover-lift enter mt-3 flex w-full items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 text-left">
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium">{{ $o['service']->name }}</span>
                            @if ($o['service']->description)<span class="mt-0.5 block text-sm text-slate-600">{{ $o['service']->description }}</span>@endif
                            <span class="mt-1 block text-sm text-slate-600">{{ $money($o['service']->price) }} por noche · {{ $o['free'] === 1 ? 'queda 1' : 'quedan '.$o['free'] }}</span>
                        </span>
                        <span class="shrink-0 text-right"><span class="block font-semibold tabular-nums">{{ $money($o['total']) }}</span><span class="block text-[13px] text-slate-600">total</span></span>
                    </button>
                @empty
                    <div class="enter mt-4 rounded-2xl bg-white p-6 text-center ring-1 ring-black/5">
                        <p class="font-medium">No hay habitaciones libres para esas fechas</p>
                        <p class="mt-1 text-sm text-slate-600">Pruebe otras fechas o menos huéspedes.</p>
                    </div>
                @endforelse
            @endif

            @if ($step === 'details' && $this->roomType)
                <h2 class="enter text-xl font-semibold">Sus datos</h2>
                <div class="enter mt-3 rounded-2xl p-4" style="background: var(--brand-soft)">
                    <p class="font-medium">{{ $this->roomType->name }} · {{ $guests }} {{ $guests === 1 ? 'persona' : 'personas' }}</p>
                    <p class="text-[15px] text-slate-700 first-letter:uppercase">{{ $fmtDate($checkin) }} → {{ $fmtDate($checkout) }} · {{ $money((float) $this->roomType->price * $nights) }}</p>
                </div>
                @error('form')<p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">{{ $message }}</p>@enderror

                @if ($this->client && ! $this->client->isVerified())
                    <div class="mt-5">@include('livewire.booking.partials.verify-codes')</div>
                @elseif ($this->client)
                    <div class="mt-5 flex items-center justify-between gap-3 rounded-2xl bg-white p-4 ring-1 ring-black/5">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $this->client->name }}</p>
                            <p class="text-sm text-slate-600">DUI {{ $this->client->maskedDui() }} · {{ Phone::display($this->client->phone) }}</p>
                        </div>
                        <button type="button" wire:click="logoutClient" class="press h-11 shrink-0 rounded-lg px-3 text-sm text-slate-600 hover:text-ink">No soy yo</button>
                    </div>
                    <form wire:submit="book" class="mt-4 grid gap-4" novalidate>
                        <div>
                            <label for="notes" class="mb-1.5 block text-sm font-medium">Hora aproximada de llegada o algo que debamos saber <span class="font-normal text-slate-600">(opcional)</span></label>
                            <textarea id="notes" wire:model="notes" rows="2" class="field h-auto py-3" maxlength="300"></textarea>
                        </div>
                        <div class="absolute -left-[9999px] h-0 overflow-hidden" aria-hidden="true"><label for="website">Sitio web</label><input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off"></div>
                        <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center rounded-xl text-base font-medium" wire:loading.attr="disabled" wire:target="book">
                            <span wire:loading.remove wire:target="book">Enviar solicitud de reserva</span><span wire:loading wire:target="book">Enviando…</span>
                        </button>
                    </form>
                @else
                    @include('livewire.booking.partials.client-auth')
                @endif
            @endif
        </main>
    @endif

    <footer class="mt-8 text-center text-[13px] text-slate-600">Reservas con <a href="{{ route('home') }}" class="hover:underline">{{ config('saas.name') }}</a></footer>
</div>
