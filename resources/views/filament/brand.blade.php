<div class="flex items-center gap-2.5">
    <x-logo-mark :size="30" />
    <span class="text-lg font-semibold tracking-tight text-gray-950 dark:text-white">
        {{ config('saas.name') }}
        @isset($suffix)
            <span class="ms-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $suffix }}</span>
        @endisset
    </span>
</div>
