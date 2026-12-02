<div class="app-safe-top mx-auto flex min-h-svh w-full max-w-md flex-col justify-center px-5 py-10">
    <a href="{{ route('home') }}" class="mx-auto flex items-center gap-2 font-semibold"><x-logo-mark :size="32" />{{ config('saas.name') }}</a>

    <main class="enter mt-8 rounded-3xl bg-white p-6 ring-1 ring-black/5 sm:p-8">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $mode === 'register' ? 'Crear mi cuenta' : 'Bienvenido' }}</h1>
        <p class="mt-1 text-[15px] text-slate-600">{{ $mode === 'register' ? 'Con su DUI, una sola vez. Le sirve en todos los negocios.' : 'Entre con su teléfono o su DUI para reservar y ver sus citas.' }}</p>

        @if (session('restricted'))
            <p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">{{ session('restricted') }}</p>
        @endif

        @if ($mode === 'register')
            <form wire:submit="register" class="mt-6 grid gap-4" novalidate>
                @foreach ([
                    ['name', 'Nombre completo (como en su DUI)', 'text', 'name', null],
                    ['dui', 'DUI', 'text', 'off', '01234567-8'],
                    ['phone', 'WhatsApp', 'tel', 'tel-national', '7000-0000'],
                    ['email', 'Correo electrónico', 'email', 'email', 'nombre@correo.com'],
                    ['password', 'Contraseña', 'password', 'new-password', null],
                    ['password_confirmation', 'Repita la contraseña', 'password', 'new-password', null],
                ] as [$f, $label, $type, $auto, $ph])
                    <div>
                        <label for="{{ $f }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                        <input id="{{ $f }}" type="{{ $type }}" wire:model="{{ $f }}" autocomplete="{{ $auto }}" @if ($ph) placeholder="{{ $ph }}" @endif
                            @if ($f === 'dui') inputmode="numeric" data-mask="dui" @elseif ($f === 'phone') inputmode="numeric" data-mask="phone" @endif class="field" @error($f) aria-invalid="true" aria-describedby="{{ $f }}-e" @enderror>
                        @error($f)<p id="{{ $f }}-e" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                        @if ($f === 'dui')<p class="mt-1.5 text-sm text-slate-600">El guion se pone solo. @if (config('saas.demo'))En esta demostración sirve cualquier DUI de 9 dígitos.@endif</p>@endif
                        @if ($f === 'password')<p class="mt-1.5 text-sm text-slate-600">Mínimo 8 caracteres, con letras y números.</p>@endif
                    </div>
                @endforeach
                <button type="submit" class="press brand-bg flex h-12 items-center justify-center rounded-xl font-medium">Crear cuenta</button>
                <p class="text-center text-sm text-slate-600">¿Ya tiene cuenta? <a href="{{ route('client.login') }}" class="font-medium underline underline-offset-2">Entrar</a></p>
            </form>
        @else
            <form wire:submit="login" class="mt-6 grid gap-4" novalidate>
                <div>
                    <label for="identifier" class="mb-1.5 block text-sm font-medium">Teléfono o DUI</label>
                    <input id="identifier" type="text" wire:model="identifier" autocomplete="username" inputmode="numeric" data-mask="dui-or-phone" placeholder="7000-0000 o 01234567-8" class="field" @error('identifier') aria-invalid="true" aria-describedby="identifier-e" @enderror>
                    @error('identifier')<p id="identifier-e" class="mt-1.5 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium">Contraseña</label>
                    <input id="password" type="password" wire:model="password" autocomplete="current-password" class="field" @error('password') aria-invalid="true" @enderror>
                    @error('password')<p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="press brand-bg flex h-12 items-center justify-center rounded-xl font-medium">Entrar</button>
                <p class="text-center text-sm text-slate-600">¿No tiene cuenta? <a href="{{ route('client.register') }}" class="font-medium underline underline-offset-2">Crear cuenta</a></p>
            </form>
        @endif
    </main>
</div>
