{{-- Confirmar el teléfono con un código. Requiere verifyCodes(), resendCodes(), $phoneCode. --}}
@php($c = \Illuminate\Support\Facades\Auth::guard('client')->user())
<div class="rounded-2xl bg-white p-5 ring-1 ring-black/5">
    <h3 class="text-lg font-semibold">Confirme que es usted</h3>
    <p class="mt-1 text-[15px] leading-relaxed text-slate-700">Le enviamos un código de 6 números a su teléfono <strong class="font-medium">{{ \App\Support\Phone::display($c?->phone) }}</strong> por WhatsApp (o por SMS si no tiene WhatsApp).</p>

    @if (session('demo_codes'))
        <p class="mt-3 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-900">Demostración (aquí no se envían mensajes reales): su código es <strong class="tabular-nums">{{ session('demo_codes.telefono', '—') }}</strong></p>
    @endif
    @if ($verifyNotice)<p class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ $verifyNotice }}</p>@endif

    <form wire:submit="verifyCodes" class="mt-4 grid gap-4" novalidate>
        @unless ($c?->phone_verified_at)
            <div>
                <label for="phoneCode" class="mb-1.5 block text-sm font-medium">Código</label>
                <input id="phoneCode" type="text" wire:model="phoneCode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" class="field text-center text-lg tracking-[.4em] tabular-nums" @error('phoneCode') aria-invalid="true" @enderror>
                @error('phoneCode')<p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
        @endunless
        <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center rounded-xl text-base font-medium" wire:loading.attr="disabled" wire:target="verifyCodes">Activar mi cuenta</button>
    </form>
    <button type="button" wire:click="resendCodes" class="press mt-3 h-11 w-full rounded-xl text-[15px] font-medium text-slate-700 hover:bg-slate-50">Enviar el código de nuevo</button>
    @error('resend')<p class="mt-1 text-center text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
    <p class="mt-2 text-center text-sm text-slate-600">¿Datos equivocados? <button type="button" wire:click="logoutClient" class="font-medium underline underline-offset-2">Empezar de nuevo</button></p>
</div>
