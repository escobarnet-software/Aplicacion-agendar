{{-- Anticipo: el cliente paga con el enlace/cuenta del negocio y reporta su comprobante. Requiere $a (Appointment u Order) y $business. --}}
@if ((float) $a->deposit_amount > 0)
    <div class="mt-5 rounded-2xl bg-amber-50 p-4 text-amber-950 ring-1 ring-amber-200">
        <p class="font-medium">Anticipo: ${{ number_format((float) $a->deposit_amount, 2) }}</p>
        @if ($a->deposit_status === 'pagado')
            <p class="mt-1 text-sm">Pagado. ¡Gracias!</p>
        @elseif ($a->deposit_status === 'reportado')
            <p class="mt-1 text-sm">Recibimos su número de comprobante ({{ $a->deposit_reference }}). El negocio lo revisa y confirma su reserva.</p>
        @else
            <p class="mt-1 text-sm">Para apartar su lugar, pague el anticipo y escriba el número de comprobante. El negocio confirma cuando lo verifica.</p>
            @if ($business->setting('deposit_link'))
                <a href="{{ $business->setting('deposit_link') }}" target="_blank" rel="noopener" class="press mt-3 flex h-11 items-center justify-center rounded-xl bg-amber-900 text-[15px] font-medium text-white">Pagar anticipo</a>
            @endif
            @if ($business->setting('deposit_instructions'))
                <p class="mt-3 whitespace-pre-line text-sm">{{ $business->setting('deposit_instructions') }}</p>
            @endif
            <a href="{{ $a->manageUrl() }}" class="mt-3 inline-block text-sm font-medium underline underline-offset-2">Ya pagué: escribir el comprobante</a>
        @endif
    </div>
@endif
