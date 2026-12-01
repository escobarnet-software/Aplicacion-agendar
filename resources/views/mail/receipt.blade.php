<x-mail::message>
# {{ $heading }}

{{ $intro }}

<x-mail::table>
| | |
|:--|--:|
@foreach ($rows as [$label, $value])
| {{ $label }} | **{{ $value }}** |
@endforeach
</x-mail::table>

@if ($items)
<x-mail::table>
| Producto | Subtotal |
|:--|--:|
@foreach ($items as [$name, $amount])
| {{ $name }} | {{ $amount }} |
@endforeach
@if ($total)
| **Total** | **{{ $total }}** |
@endif
</x-mail::table>
@endif

@if ($note)
<x-mail::panel>
{{ $note }}
</x-mail::panel>
@endif

<x-mail::button :url="$url">
Ver detalle
</x-mail::button>

Guarde este correo como comprobante.

{{ $businessName }} · Reservas con {{ config('saas.name') }}
</x-mail::message>
