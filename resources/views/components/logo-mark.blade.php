@props(['size' => 32])
<svg {{ $attributes }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" fill="none" aria-hidden="true">
    <rect width="32" height="32" rx="9" fill="#1D4ED8"/>
    <rect x="8" y="9.5" width="16" height="14" rx="3" stroke="#fff" stroke-width="2"/>
    <path d="M12 7.5v4M20 7.5v4" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
    <path d="M12.5 17.2l2.3 2.3 4.7-4.7" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
