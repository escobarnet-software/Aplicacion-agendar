@php
    use App\Support\Phone;
    use App\Enums\AppointmentStatus;
    $fmt = fn ($a) => ucfirst($a->localStart()->translatedFormat('l j \d\e F')).', '.$a->localStart()->format('g:i').' '.($a->localStart()->hour < 12 ? 'a. m.' : 'p. m.');
@endphp
<div class="app-content mx-auto min-h-svh w-full max-w-xl">
    <header class="app-safe-top bg-white px-5 pb-5 pt-4">
        <h1 class="text-[26px] font-semibold tracking-tight">Mis reservas</h1>
        <p class="mt-1 text-[15px] text-slate-600">En todos los negocios donde ha reservado.</p>
    </header>
    <div class="px-5">

    @if ($orders->isNotEmpty())
        <h2 class="mt-6 text-lg font-semibold">Pedidos para recoger</h2>
        @foreach ($orders as $o)
            <a href="{{ $o->manageUrl() }}" class="press enter mt-3 block rounded-2xl bg-white p-4 ring-1 ring-black/5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $o->business->name }} · {{ $o->code }}</p>
                        <p class="truncate text-[15px] text-slate-700">{{ $o->items->map(fn ($i) => $i->quantity.'× '.$i->name)->implode(', ') }}</p>
                        <p class="mt-1 text-[15px] font-medium first-letter:uppercase">Recoge {{ $o->localPickup()->locale('es')->translatedFormat('l j, g:i A') }}</p>
                    </div>
                    <span class="shrink-0 font-semibold tabular-nums">${{ number_format((float) $o->total, 2) }}</span>
                </div>
                <p @class(['mt-3 inline-flex rounded-full px-3 py-1 text-[13px] font-medium', 'bg-amber-50 text-amber-900' => $o->status === \App\Enums\OrderStatus::Received, 'bg-emerald-50 text-emerald-900' => $o->status !== \App\Enums\OrderStatus::Received])>{{ $o->status->clientLabel() }}</p>
            </a>
        @endforeach
    @endif

    <h2 class="mt-6 text-lg font-semibold">Próximas</h2>
    @forelse ($upcoming as $a)
        <article class="enter mt-3 rounded-2xl bg-white p-4 ring-1 ring-black/5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ $a->business->name }}</p>
                    <p class="text-[15px] text-slate-700">{{ match ($a->business->mode()) {
                        \App\Enums\BookingMode::Tables => 'Mesa para '.$a->party_size.' personas',
                        \App\Enums\BookingMode::Stays => $a->service->name.' · '.$a->nights().' '.($a->nights() === 1 ? 'noche' : 'noches'),
                        default => $a->service->name.' · '.$a->staff->name,
                    } }}</p>
                    <p class="mt-1 text-[15px] font-medium">{{ $fmt($a) }}</p>
                </div>
            </div>
            <div class="mt-3"><x-client-status :status="$a->status" hint /></div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a href="{{ $a->manageUrl() }}" class="press flex h-11 items-center justify-center rounded-xl bg-slate-900 text-[15px] font-medium text-white">Ver detalle</a>
                @if ($a->business->phone)
                    <a href="https://wa.me/{{ Phone::forWhatsapp($a->business->phone) }}?text={{ rawurlencode('Hola, le escribo por mi cita del '.$fmt($a).' ('.$a->service->name.').') }}" target="_blank" class="press flex h-11 items-center justify-center rounded-xl text-[15px] font-medium ring-1 ring-slate-200 hover:bg-slate-50">Escribir al negocio</a>
                @endif
            </div>
        </article>
    @empty
        <p class="mt-3 rounded-2xl bg-white p-6 text-center text-slate-600 ring-1 ring-black/5">No tiene citas próximas.</p>
    @endforelse

    @if ($past->isNotEmpty())
        <h2 class="mt-10 text-lg font-semibold">Historial</h2>
        <ul class="mt-3 divide-y divide-slate-100 rounded-2xl bg-white px-4 ring-1 ring-black/5">
            @foreach ($past as $a)
                <li class="flex items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-[15px] font-medium">{{ $a->business->name }} · {{ $a->service->name }}</p>
                        <p class="text-sm text-slate-600">{{ $fmt($a) }}</p>
                    </div>
                    <span class="shrink-0 text-sm text-slate-600">{{ $a->status->clientLabel() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
    </div>
    <x-client-tabbar active="appointments" />
</div>
