@php
    use App\Support\Phone;
    use App\Enums\AppointmentStatus;
    $fmt = fn ($a) => ucfirst($a->localStart()->translatedFormat('l j \d\e F')).', '.$a->localStart()->format('g:i').' '.($a->localStart()->hour < 12 ? 'a. m.' : 'p. m.');
@endphp
<div class="mx-auto w-full max-w-xl px-4 pb-12 pt-6 sm:pt-10">
    <header class="flex items-center justify-between gap-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold"><x-logo-mark :size="28" />{{ config('saas.name') }}</a>
        <button type="button" wire:click="logout" class="press h-11 rounded-lg px-3 text-sm text-slate-600 hover:text-ink">Cerrar sesión</button>
    </header>

    <section class="mt-6 rounded-3xl bg-white p-5 ring-1 ring-black/5">
        <p class="text-xl font-semibold tracking-tight">Hola, {{ \Illuminate\Support\Str::before(trim($client->name), ' ') }}</p>
        <p class="mt-1 text-sm text-slate-600">DUI {{ $client->maskedDui() }} · {{ Phone::display($client->phone) }} · {{ $client->email }}</p>
    </section>

    <h1 class="mt-8 text-xl font-semibold">Próximas citas</h1>
    @forelse ($upcoming as $a)
        <article class="enter mt-3 rounded-2xl bg-white p-4 ring-1 ring-black/5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ $a->business->name }}</p>
                    <p class="text-[15px] text-slate-700">{{ $a->service->name }} · {{ $a->staff->name }}</p>
                    <p class="mt-1 text-[15px] font-medium">{{ $fmt($a) }}</p>
                </div>
                <span @class(['shrink-0 rounded-full px-3 py-1 text-[13px] font-medium', 'bg-amber-50 text-amber-900' => $a->status === AppointmentStatus::Pending, 'bg-emerald-50 text-emerald-900' => $a->status === AppointmentStatus::Confirmed])>{{ $a->status->getLabel() }}</span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a href="{{ $a->manageUrl() }}" class="press flex h-11 items-center justify-center rounded-xl bg-slate-900 text-[15px] font-medium text-white">Ver o cambiar</a>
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
                    <span class="shrink-0 text-sm text-slate-600">{{ $a->status->getLabel() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
