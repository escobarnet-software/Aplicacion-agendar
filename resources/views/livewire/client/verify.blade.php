<div class="app-safe-top mx-auto flex min-h-svh w-full max-w-md flex-col justify-center px-5 py-10">
    <a href="{{ route('home') }}" class="mx-auto flex items-center gap-2 font-semibold"><x-logo-mark :size="32" />{{ config('saas.name') }}</a>
    <main class="enter mt-8">
        @include('livewire.booking.partials.verify-codes')
    </main>
</div>
