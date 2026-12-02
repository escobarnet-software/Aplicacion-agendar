<div class="app-safe-top mx-auto flex min-h-svh w-full max-w-md flex-col justify-center px-5 py-10">
    <a href="{{ route('home') }}" class="mx-auto flex items-center gap-2 font-semibold"><x-logo-mark :size="32" />{{ config('saas.name') }}</a>
    <main class="enter mt-8 rounded-3xl bg-white p-6 ring-1 ring-black/5 sm:p-8">
        <h1 class="text-2xl font-semibold tracking-tight">Complete su nombre</h1>
        <p class="mt-1 text-[15px] leading-relaxed text-slate-600">Para seguir usando su cuenta necesitamos su nombre y apellido reales. Así los negocios saben a quién atienden.</p>
        <form wire:submit="save" class="mt-6 grid gap-4" novalidate>
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium">Nombre completo</label>
                <input id="name" type="text" wire:model="name" autocomplete="name" placeholder="Nombre y apellido" class="field" @error('name') aria-invalid="true" aria-describedby="name-e" @enderror>
                @error('name')<p id="name-e" class="mt-1.5 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
                <p class="mt-1.5 text-sm text-slate-600">Sin apodos. Ej.: Juan José Pérez López.</p>
            </div>
            <button type="submit" class="press brand-bg flex h-12 items-center justify-center rounded-xl font-medium">Guardar y continuar</button>
        </form>
    </main>
</div>
