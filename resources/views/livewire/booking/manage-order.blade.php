@php
    $o = $this->order;
    $business = $o->business;
    $money = fn ($v) => '$'.number_format((float) $v, 2);
@endphp
<div class="mx-auto flex min-h-svh w-full max-w-xl flex-col px-4 pb-10 pt-6 sm:pt-10">
    @include('livewire.booking.partials.business-header')
    <main class="mt-8 flex-1">
        @if ($notice)<p class="enter mb-4 rounded-2xl bg-emerald-50 px-4 py-3 text-[15px] text-emerald-900" role="status">{{ $notice }}</p>@endif
        <section class="rounded-3xl bg-white p-6 ring-1 ring-black/5">
            <p class="text-sm font-medium text-slate-600">Pedido {{ $o->code }}</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight">{{ $o->status->clientLabel() }}</h1>
            <p class="mt-2 text-[15px] text-slate-700 first-letter:uppercase">Recoge {{ $o->localPickup()->locale('es')->translatedFormat('l j \d\e F, g:i A') }}</p>
            <ul class="mt-5 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4">
                @foreach ($o->items as $i)
                    <li class="flex justify-between gap-3 py-3 text-[15px]"><span>{{ $i->quantity }}× {{ $i->name }}</span><span class="tabular-nums">{{ $money($i->subtotal()) }}</span></li>
                @endforeach
                <li class="flex justify-between gap-3 py-3 font-semibold"><span>Total</span><span class="tabular-nums">{{ $money($o->total) }}</span></li>
            </ul>
            @if ($o->status->isActive())
                @include('livewire.booking.partials.deposit-box', ['a' => $o])
                @if ((float) $o->deposit_amount > 0 && ! in_array($o->deposit_status, ['pagado', 'reportado'], true))
                    <form wire:submit="reportDeposit" class="mt-3 flex gap-2">
                        <label for="depositReference" class="sr-only">Número de comprobante</label>
                        <input id="depositReference" type="text" wire:model="depositReference" placeholder="N.º de comprobante" class="field min-w-0 flex-1">
                        <button type="submit" class="press brand-bg h-12 shrink-0 rounded-xl px-4 font-medium">Ya pagué</button>
                    </form>
                    @error('depositReference')<p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                @endif
            @endif
            @if ($o->status === \App\Enums\OrderStatus::Received)
                <button type="button" wire:click="cancel" wire:confirm="¿Cancelar su pedido?" class="press mt-5 flex h-12 w-full items-center justify-center rounded-xl font-medium text-rose-700 hover:bg-rose-50">Cancelar pedido</button>
            @endif
            <a href="{{ route('booking.order', $business->slug) }}" class="press mt-3 flex h-12 items-center justify-center rounded-xl font-medium ring-1 ring-slate-200 hover:bg-slate-50">Hacer otro pedido</a>
        </section>
    </main>
</div>
