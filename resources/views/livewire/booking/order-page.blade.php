@php
    use App\Support\Phone;
    $business = $this->business;
    $tz = $business->timezone;
    $money = fn ($v) => '$'.number_format((float) $v, 2);
    $fmtTime = fn (string $hhmm) => \Carbon\CarbonImmutable::createFromFormat('H:i', $hhmm)->format('g:i').' '.((int) substr($hhmm, 0, 2) < 12 ? 'a. m.' : 'p. m.');
    $steps = ['menu' => 'Menú', 'pickup' => 'Hora', 'details' => 'Sus datos'];
    $stepIndex = array_search($step, array_keys($steps), true);
    $count = $this->itemCount();
@endphp

<div class="mx-auto flex min-h-svh w-full max-w-xl flex-col px-4 pb-32 pt-6 sm:pt-10">
    @include('livewire.booking.partials.business-header')

    @if ($step === 'done' && $this->order)
        @php($o = $this->order)
        <section class="enter mt-8 rounded-3xl bg-white p-6 ring-1 ring-black/5 sm:p-8" aria-live="polite">
            <p class="text-sm font-medium text-slate-600">Pedido {{ $o->code }}</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight">Pedido enviado</h2>
            <p class="mt-2 text-slate-600">{{ $business->name }} recibió su pedido. <strong class="font-medium text-ink">Todavía no está confirmado:</strong> le avisamos por WhatsApp cuando lo acepten y cuando esté listo.</p>
            <ul class="mt-5 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4">
                @foreach ($o->items as $i)
                    <li class="flex justify-between gap-3 py-3 text-[15px]"><span>{{ $i->quantity }}× {{ $i->name }}</span><span class="tabular-nums">{{ $money($i->subtotal()) }}</span></li>
                @endforeach
                <li class="flex justify-between gap-3 py-3 font-semibold"><span>Total</span><span class="tabular-nums">{{ $money($o->total) }}</span></li>
            </ul>
            <p class="mt-4 text-[15px]">Recoge: <strong class="font-medium first-letter:uppercase">{{ $o->localPickup()->locale('es')->translatedFormat('l j \d\e F, g:i A') }}</strong></p>
            @include('livewire.booking.partials.deposit-box', ['a' => $o])
            <a href="{{ $o->manageUrl() }}" class="press brand-bg mt-6 flex h-12 items-center justify-center rounded-xl font-medium">Ver mi pedido</a>
        </section>
    @else
        <nav class="mt-6" aria-label="Pasos del pedido">
            <ol class="grid grid-cols-3 gap-1.5">
                @foreach ($steps as $key => $label)
                    @php($i = $loop->index)
                    <li class="min-w-0">
                        <span @class(['block h-1.5 rounded-full transition-colors duration-300', 'brand-bg' => $i <= $stepIndex, 'bg-slate-200' => $i > $stepIndex])></span>
                        <span @class(['mt-1.5 block truncate text-[13px]', 'font-medium text-ink' => $i === $stepIndex, 'text-slate-600' => $i !== $stepIndex])>{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </nav>

        <main class="mt-6 flex-1" wire:key="order-{{ $step }}">
            @if ($step !== 'menu')
                <button type="button" wire:click="back" class="press -ml-2 mb-3 inline-flex h-11 items-center gap-1 rounded-lg px-2 text-[15px] text-slate-600 hover:text-ink">
                    <svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3.5 5.5 8l4.5 4.5"/></svg>
                    Volver
                </button>
            @endif

            @if ($step === 'menu')
                <h2 class="enter text-xl font-semibold">¿Qué desea pedir?</h2>
                <p class="enter text-sm text-slate-600">Pase a recogerlo a la hora que elija.</p>
                @error('cart')<p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $message }}</p>@enderror
                @forelse ($this->products->groupBy(fn ($p) => $p->category ?: 'Menú') as $category => $items)
                    <h3 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-600">{{ $category }}</h3>
                    <ul class="mt-2 grid gap-2">
                        @foreach ($items as $p)
                            @php($q = $cart[$p->id] ?? 0)
                            <li class="flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-black/5">
                                @if ($p->photo_path)
                                    <img src="{{ Storage::disk('public')->url($p->photo_path) }}" alt="" class="size-16 shrink-0 rounded-xl object-cover">
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium leading-snug">{{ $p->name }}</p>
                                    @if ($p->description)<p class="mt-0.5 line-clamp-2 text-sm text-slate-600">{{ $p->description }}</p>@endif
                                    <p class="mt-1 text-[15px] font-semibold tabular-nums">{{ $money($p->price) }}</p>
                                </div>
                                @if ($q > 0)
                                    <div class="flex shrink-0 items-center gap-1">
                                        <button type="button" wire:click="remove({{ $p->id }})" class="press flex size-10 items-center justify-center rounded-full ring-1 ring-slate-200" aria-label="Quitar uno de {{ $p->name }}">−</button>
                                        <span class="w-6 text-center font-semibold tabular-nums" aria-live="polite">{{ $q }}</span>
                                        <button type="button" wire:click="add({{ $p->id }})" class="press brand-bg flex size-10 items-center justify-center rounded-full" aria-label="Agregar otro {{ $p->name }}">+</button>
                                    </div>
                                @else
                                    <button type="button" wire:click="add({{ $p->id }})" class="press brand-bg h-10 shrink-0 rounded-full px-4 text-sm font-medium">Agregar</button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @empty
                    <p class="mt-4 rounded-2xl bg-white p-6 text-center text-slate-600 ring-1 ring-black/5">El menú todavía no está disponible.</p>
                @endforelse
            @endif

            @if ($step === 'pickup')
                <h2 class="enter text-xl font-semibold">¿A qué hora pasa a recoger?</h2>
                @error('slot')<p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $message }}</p>@enderror
                @if (empty($this->days))
                    <p class="mt-4 rounded-2xl bg-white p-6 text-center text-slate-600 ring-1 ring-black/5">No hay horas disponibles para recoger en los próximos días.</p>
                @else
                    <div class="-mx-4 mt-4 overflow-x-auto px-4 [scrollbar-width:none]" role="group" aria-label="Días">
                        <div class="flex gap-2 pb-1">
                            @foreach ($this->days as $day => $n)
                                @php($d = \Carbon\CarbonImmutable::parse($day, $tz)->locale('es'))
                                <button type="button" wire:click="selectDate('{{ $day }}')" aria-pressed="{{ $date === $day ? 'true' : 'false' }}"
                                    @class(['press flex h-[72px] w-16 shrink-0 flex-col items-center justify-center rounded-2xl border', 'brand-bg border-transparent' => $date === $day, 'border-slate-200 bg-white' => $date !== $day])>
                                    <span class="text-[13px] capitalize opacity-80">{{ $d->isToday() ? 'hoy' : $d->translatedFormat('D') }}</span>
                                    <span class="text-xl font-semibold tabular-nums leading-tight">{{ $d->day }}</span>
                                    <span class="text-[13px] capitalize opacity-80">{{ $d->translatedFormat('M') }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-4">
                        @foreach ($this->pickupTimes as $s)
                            <button type="button" wire:click="selectTime('{{ $s['time'] }}')" class="press h-12 rounded-xl border border-slate-200 bg-white text-[15px] font-medium tabular-nums hover:border-slate-300">{{ $fmtTime($s['time']) }}</button>
                        @endforeach
                    </div>
                @endif
            @endif

            @if ($step === 'details')
                <h2 class="enter text-xl font-semibold">Revise y envíe</h2>
                <div class="enter mt-3 rounded-2xl p-4" style="background: var(--brand-soft)">
                    @foreach ($this->products->filter(fn ($p) => isset($cart[$p->id])) as $p)
                        <p class="flex justify-between gap-3 text-[15px]"><span>{{ $cart[$p->id] }}× {{ $p->name }}</span><span class="tabular-nums">{{ $money($p->price * $cart[$p->id]) }}</span></p>
                    @endforeach
                    <p class="mt-2 flex justify-between gap-3 border-t border-black/10 pt-2 font-semibold"><span>Total</span><span class="tabular-nums">{{ $money($this->total()) }}</span></p>
                    <p class="mt-1 text-sm text-slate-700 first-letter:uppercase">Recoge {{ \Carbon\CarbonImmutable::parse($date, $tz)->locale('es')->translatedFormat('l j \d\e F') }}, {{ $fmtTime($time) }}</p>
                </div>
                @error('form')<p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">{{ $message }}</p>@enderror
                @if ($this->client && ! $this->client->isVerified())
                    <div class="mt-5">@include('livewire.booking.partials.verify-codes')</div>
                @elseif ($this->client)
                    <div class="mt-5 flex items-center justify-between gap-3 rounded-2xl bg-white p-4 ring-1 ring-black/5">
                        <div class="min-w-0"><p class="truncate font-medium">{{ $this->client->name }}</p><p class="text-sm text-slate-600">{{ Phone::display($this->client->phone) }}</p></div>
                        <button type="button" wire:click="logoutClient" class="press h-11 shrink-0 rounded-lg px-3 text-sm text-slate-600 hover:text-ink">No soy yo</button>
                    </div>
                    <form wire:submit="place" class="mt-4 grid gap-4" novalidate>
                        <div>
                            <label for="notes" class="mb-1.5 block text-sm font-medium">Indicaciones <span class="font-normal text-slate-600">(opcional)</span></label>
                            <textarea id="notes" wire:model="notes" rows="2" maxlength="300" placeholder="Sin cebolla, salsa aparte…" class="field h-auto py-3"></textarea>
                        </div>
                        <div class="absolute -left-[9999px] h-0 overflow-hidden" aria-hidden="true"><label for="website">Sitio web</label><input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off"></div>
                        <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center rounded-xl text-base font-medium" wire:loading.attr="disabled" wire:target="place">
                            <span wire:loading.remove wire:target="place">Enviar pedido · {{ $money($this->total()) }}</span><span wire:loading wire:target="place">Enviando…</span>
                        </button>
                        <p class="text-center text-sm text-slate-600">Paga al recoger, salvo que el negocio pida anticipo.</p>
                    </form>
                @else
                    @include('livewire.booking.partials.client-auth')
                @endif
            @endif
        </main>

        @if ($step === 'menu' && $count > 0)
            <div class="fixed inset-x-0 bottom-0 z-20 border-t border-black/5 bg-white/95 px-4 pt-3 backdrop-blur" style="padding-bottom: max(12px, env(safe-area-inset-bottom))">
                <button type="button" wire:click="toPickup" class="press brand-bg mx-auto flex h-12 w-full max-w-xl items-center justify-between rounded-xl px-5 font-medium">
                    <span>Ver pedido ({{ $count }})</span><span class="tabular-nums">{{ $money($this->total()) }}</span>
                </button>
            </div>
        @endif
    @endif
</div>
