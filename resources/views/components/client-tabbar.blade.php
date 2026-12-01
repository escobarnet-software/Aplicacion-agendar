@props(['active' => 'home'])
@php
    $tabs = [
        'home' => ['Inicio', route('client.home'), 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z'],
        'search' => ['Reservar', route('client.search'), 'M11 4a7 7 0 1 0 4.4 12.4L20 21M11 4a7 7 0 0 1 7 7'],
        'appointments' => ['Mis reservas', route('client.appointments'), 'M7 3v3M17 3v3M4 8h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z'],
        'profile' => ['Perfil', route('client.profile'), 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c1-4 4.5-6 8-6s7 2 8 6'],
    ];
@endphp
<nav class="app-tabbar fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 backdrop-blur" aria-label="Secciones">
    <ul class="mx-auto grid max-w-xl grid-cols-4">
        @foreach ($tabs as $key => [$label, $url, $path])
            <li>
                <a href="{{ $url }}" wire:navigate @if ($key === $active) aria-current="page" @endif
                    @class(['press flex h-16 flex-col items-center justify-center gap-1 text-[12px] font-medium', 'text-[var(--brand)]' => $key === $active, 'text-slate-600' => $key !== $active])>
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $key === $active ? 2.2 : 1.7 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
