{{-- Encabezado del negocio (todas las páginas de reserva). Requiere $business. --}}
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
