<div class="app-content mx-auto min-h-svh w-full max-w-xl">
    <header class="app-safe-top sticky top-0 z-10 bg-white px-5 pb-3 pt-4 shadow-[0_1px_0_rgba(15,23,42,.06)]">
        <h1 class="text-[26px] font-semibold tracking-tight">Reservar</h1>
        <label class="relative mt-3 block">
            <span class="sr-only">Buscar negocio</span>
            <svg class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nombre del negocio o municipio" class="field bg-slate-50" style="padding-left: 2.75rem" autocomplete="off">
        </label>
        <div class="-mx-5 mt-3 overflow-x-auto px-5 [scrollbar-width:none]">
            <div class="flex gap-2 pb-1">
                <button type="button" wire:click="$set('type', '')" @class(['press h-9 shrink-0 rounded-full px-4 text-sm font-medium', 'bg-ink text-white' => $type === '', 'bg-slate-100 text-slate-700' => $type !== ''])>Todos</button>
                @foreach ($types as $t)
                    <button type="button" wire:click="$set('type', '{{ $t->value }}')" @class(['press h-9 shrink-0 rounded-full px-4 text-sm font-medium', 'bg-ink text-white' => $type === $t->value, 'bg-slate-100 text-slate-700' => $type !== $t->value])>{{ $t->getLabel() }}</button>
                @endforeach
            </div>
        </div>
    </header>

    <main class="px-5 pt-4" wire:loading.class="opacity-60">
        @forelse ($businesses as $b)
            <a href="{{ route('booking.show', $b->slug) }}?desde=app" wire:key="b-{{ $b->id }}" class="press enter mb-3 flex items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-black/5">
                @if ($b->logoUrl())
                    <img src="{{ $b->logoUrl() }}" alt="" class="size-14 shrink-0 rounded-2xl object-cover">
                @else
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl text-base font-semibold text-white" style="background: {{ $b->brand_color }}" aria-hidden="true">{{ $b->initials() }}</span>
                @endif
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold">{{ $b->name }}</span>
                    <span class="block truncate text-sm text-slate-600">{{ $b->type?->getLabel() }}</span>
                    <span class="block truncate text-sm text-slate-600">{{ collect([$b->municipality, $b->department])->filter()->implode(', ') }}</span>
                </span>
                <span class="shrink-0 rounded-full bg-[var(--brand-soft)] px-3 py-1.5 text-sm font-medium text-[var(--brand)]">Reservar</span>
            </a>
        @empty
            <div class="mt-10 text-center">
                <p class="font-medium">No encontramos negocios con esa búsqueda</p>
                <p class="mt-1 text-sm text-slate-600">Pruebe con otro nombre o municipio.</p>
            </div>
        @endforelse
    </main>

    <x-client-tabbar active="search" />
</div>
