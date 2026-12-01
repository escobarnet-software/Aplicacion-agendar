<x-mail::message>
# Confirme su correo

Hola {{ \Illuminate\Support\Str::before(trim($client->name), ' ') }}, este es su código para activar su cuenta en {{ config('saas.name') }}:

<x-mail::panel>
<span style="font-size: 28px; letter-spacing: 6px; font-weight: 600">{{ $code }}</span>
</x-mail::panel>

Vence en {{ \App\Services\ClientVerification::MINUTES }} minutos. También le enviamos otro código a su WhatsApp: necesita los dos.

Si usted no creó esta cuenta, ignore este correo.

{{ config('saas.name') }}
</x-mail::message>
