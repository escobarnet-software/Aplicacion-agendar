@php
    use App\Support\Phone;
    $fmtTime = fn ($d) => $d->format('g:i').' '.($d->hour < 12 ? 'a. m.' : 'p. m.');
@endphp
<div class="app-content mx-auto min-h-svh w-full max-w-xl">
    <header class="app-safe-top bg-white px-5 pb-5 pt-4">
        <div class="flex items-center justify-between">
            <span class="flex items-center gap-2 text-[15px] font-semibold"><x-logo-mark :size="26" />{{ config('saas.name') }}</span>
            <a href="{{ route('client.profile') }}" wire:navigate class="press flex size-10 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-700" aria-label="Perfil">
                {{ \App\Support\Avatar::initials($client->name) }}
            </a>
        </div>
        <h1 class="mt-5 text-[26px] font-semibold leading-tight tracking-tight">Hola, {{ \Illuminate\Support\Str::before(trim($client->name), ' ') }}</h1>
        <p class="mt-1 text-[15px] text-slate-600">{{ $next ? 'Esta es su próxima cita.' : 'No tiene citas próximas.' }}</p>
    </header>

    <main class="space-y-6 px-5 pt-5">
        @if ($next)
            @php($start = $next->localStart())
            <article class="enter overflow-hidden rounded-3xl bg-[var(--brand)] text-white shadow-sm">
                <div class="flex items-stretch">
                    <div class="flex w-24 shrink-0 flex-col items-center justify-center bg-black/15 py-5">
                        <span class="text-sm font-medium uppercase opacity-90">{{ $start->locale('es')->translatedFormat('M') }}</span>
                        <span class="text-4xl font-semibold leading-none tabular-nums">{{ $start->day }}</span>
                        <span class="mt-1 text-sm capitalize opacity-90">{{ $start->locale('es')->translatedFormat('D') }}</span>
                    </div>
                    <div class="min-w-0 flex-1 p-5">
                        <p class="text-2xl font-semibold tabular-nums">{{ $fmtTime($start) }}</p>
                        <p class="mt-1 truncate font-medium">{{ $next->business->name }}</p>
                        <p class="truncate text-[15px] opacity-90">{{ $next->service->name }} · {{ $next->staff->name }}</p>
                        <span class="mt-3 inline-flex rounded-full bg-white/20 px-3 py-1 text-[13px] font-medium">{{ $next->status->clientLabel() }}</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 border-t border-white/20">
                    <a href="{{ $next->manageUrl() }}" class="press flex h-12 items-center justify-center text-[15px] font-medium hover:bg-white/10">Ver o cambiar</a>
                    @if ($next->business->phone)
                        <a href="https://wa.me/{{ Phone::forWhatsapp($next->business->phone) }}" target="_blank" class="press flex h-12 items-center justify-center border-l border-white/20 text-[15px] font-medium hover:bg-white/10">Escribir al negocio</a>
                    @endif
                </div>
            </article>
            @if ($moreCount)
                <a href="{{ route('client.appointments') }}" wire:navigate class="press -mt-3 block text-center text-sm font-medium text-[var(--brand)]">Y {{ $moreCount }} {{ $moreCount === 1 ? 'cita más' : 'citas más' }} →</a>
            @endif
        @else
            <article class="enter rounded-3xl bg-white p-6 text-center ring-1 ring-black/5">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-[var(--brand-soft)]" aria-hidden="true">
                    <svg class="size-7 text-[var(--brand)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M7 3v3M17 3v3M4 8h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM12 12v5M9.5 14.5h5"/></svg>
                </span>
                <p class="mt-4 text-lg font-semibold">Reserve su primera cita</p>
                <p class="mt-1 text-[15px] text-slate-600">Busque su clínica, barbería o salón y elija el horario que le quede mejor.</p>
            </article>
        @endif

        <a href="{{ route('client.search') }}" wire:navigate class="press flex h-14 w-full items-center justify-center gap-2 rounded-2xl bg-ink text-base font-medium text-white">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Reservar una cita
        </a>

        @if ($recentBusinesses->isNotEmpty())
            <section>
                <h2 class="text-base font-semibold">Reservar de nuevo</h2>
                <ul class="mt-3 grid gap-2">
                    @foreach ($recentBusinesses as $b)
                        <li>
                            <a href="{{ route('booking.show', $b->slug) }}?desde=app" class="press flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-black/5">
                                @if ($b->logoUrl())
                                    <img src="{{ $b->logoUrl() }}" alt="" class="size-12 rounded-xl object-cover">
                                @else
                                    <span class="flex size-12 items-center justify-center rounded-xl text-sm font-semibold text-white" style="background: {{ $b->brand_color }}" aria-hidden="true">{{ $b->initials() }}</span>
                                @endif
                                <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ $b->name }}</span><span class="block truncate text-sm text-slate-600">{{ $b->type?->getLabel() }} · {{ $b->municipality }}</span></span>
                                <svg class="size-5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m8 5 5 5-5 5"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>

    <x-client-tabbar active="home" />
</div>
