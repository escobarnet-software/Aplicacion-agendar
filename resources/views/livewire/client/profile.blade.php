<div class="app-content mx-auto min-h-svh w-full max-w-xl">
    <header class="app-safe-top bg-white px-5 pb-5 pt-4">
        <h1 class="text-[26px] font-semibold tracking-tight">Perfil</h1>
        <p class="mt-1 text-[15px] text-slate-600">DUI {{ $client->maskedDui() }}</p>
    </header>

    <main class="space-y-5 px-5 pt-5">
        @if ($saved)
            <p class="enter rounded-2xl bg-emerald-50 px-4 py-3 text-[15px] text-emerald-900" role="status">{{ $saved }}</p>
        @endif

        <form wire:submit="save" class="grid gap-4 rounded-3xl bg-white p-5 ring-1 ring-black/5" novalidate>
            <h2 class="font-semibold">Mis datos</h2>
            @foreach ([['name', 'Nombre completo', 'text', 'name'], ['phone', 'WhatsApp', 'tel', 'tel-national'], ['email', 'Correo electrónico', 'email', 'email']] as [$f, $label, $type, $auto])
                <div>
                    <label for="{{ $f }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                    <input id="{{ $f }}" type="{{ $type }}" wire:model="{{ $f }}" autocomplete="{{ $auto }}" @if ($f === 'phone') inputmode="numeric" data-mask="phone" maxlength="9" @endif class="field" @error($f) aria-invalid="true" aria-describedby="{{ $f }}-e" @enderror>
                    @error($f)<p id="{{ $f }}-e" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <p class="text-sm text-slate-600">Para cambiar su DUI, escriba al negocio o a soporte.</p>
            <button type="submit" class="press brand-bg h-12 rounded-xl font-medium">Guardar cambios</button>
        </form>

        <form wire:submit="changePassword" class="grid gap-4 rounded-3xl bg-white p-5 ring-1 ring-black/5" novalidate>
            <h2 class="font-semibold">Cambiar contraseña</h2>
            @foreach ([['current_password', 'Contraseña actual', 'current-password'], ['password', 'Contraseña nueva', 'new-password'], ['password_confirmation', 'Repita la nueva', 'new-password']] as [$f, $label, $auto])
                <div>
                    <label for="{{ $f }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                    <input id="{{ $f }}" type="password" wire:model="{{ $f }}" autocomplete="{{ $auto }}" class="field" @error($f) aria-invalid="true" aria-describedby="{{ $f }}-e" @enderror>
                    @error($f)<p id="{{ $f }}-e" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <button type="submit" class="press h-12 rounded-xl font-medium ring-1 ring-slate-200">Cambiar contraseña</button>
        </form>

        <button type="button" wire:click="logout" class="press h-12 w-full rounded-xl font-medium text-rose-700 ring-1 ring-rose-100 hover:bg-rose-50">Cerrar sesión</button>
        <p class="pb-4 text-center text-[13px] text-slate-600"><a href="{{ route('legal.privacy') }}" class="underline">Privacidad</a> · <a href="{{ route('legal.terms') }}" class="underline">Términos</a></p>
    </main>

    <x-client-tabbar active="profile" />
</div>
