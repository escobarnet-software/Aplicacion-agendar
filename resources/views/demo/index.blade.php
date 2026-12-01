@php
    $btn = 'press inline-flex h-12 items-center justify-center gap-2 rounded-xl px-5 text-[15px] font-medium';
    $quick = function (string $role, string $label, string $style = 'primary') use ($demo, $btn) {
        if (! $demo) {
            return '';
        }
        $cls = $style === 'primary' ? 'bg-[var(--brand)] text-white' : 'bg-white text-ink ring-1 ring-slate-200 hover:bg-slate-50';

        return '<form method="POST" action="'.route('demo.login', $role).'" class="contents">'.csrf_field().'<button type="submit" class="'.$btn.' '.$cls.' w-full sm:w-auto">'.e($label).'</button></form>';
    };
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Empiece aquí — {{ config('saas.name') }}</title>
    <meta name="description" content="Cómo funciona {{ config('saas.name') }}: la app del cliente, el panel del negocio y la administración, paso a paso.">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400..600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>:root { --brand: #1d4ed8; --brand-soft: #eff6ff; }</style>
</head>
<body class="bg-paper font-sans text-ink antialiased">
<div class="mx-auto w-full max-w-4xl px-4 pb-16 pt-6 sm:px-6 sm:pt-10">
    <header class="flex items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold"><x-logo-mark :size="30" />{{ config('saas.name') }}</a>
        <a href="{{ route('home') }}" class="text-sm font-medium text-slate-600 underline-offset-4 hover:underline">Ver la página comercial</a>
    </header>

    <section class="mt-10">
        <p class="text-sm font-medium text-[var(--brand)]">Empiece aquí</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Cómo funciona {{ config('saas.name') }}, paso a paso</h1>
        <p class="mt-3 max-w-2xl text-[17px] leading-relaxed text-slate-700">Hay tres partes. Cada una la usa una persona distinta:</p>

        <ol class="mt-6 grid gap-3 sm:grid-cols-3">
            <li class="rounded-2xl bg-white p-5 ring-1 ring-black/5">
                <span class="text-sm font-medium text-slate-600">1 · El cliente</span>
                <p class="mt-1 text-lg font-semibold">App del cliente</p>
                <p class="mt-1 text-[15px] text-slate-700">En su teléfono. Busca un negocio, reserva y ve sus citas.</p>
            </li>
            <li class="rounded-2xl bg-white p-5 ring-1 ring-black/5">
                <span class="text-sm font-medium text-slate-600">2 · El negocio</span>
                <p class="mt-1 text-lg font-semibold">Panel del negocio</p>
                <p class="mt-1 text-[15px] text-slate-700">Web. El dueño, la recepción y los profesionales manejan la agenda.</p>
            </li>
            <li class="rounded-2xl bg-white p-5 ring-1 ring-black/5">
                <span class="text-sm font-medium text-slate-600">3 · Escobar Net</span>
                <p class="mt-1 text-lg font-semibold">Administración</p>
                <p class="mt-1 text-[15px] text-slate-700">Web. Usted ve todos los negocios, cobra los planes y da soporte.</p>
            </li>
        </ol>
        @unless ($demo)
            <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">Los botones de acceso rápido solo aparecen en la versión de demostración.</p>
        @endunless
    </section>

    {{-- Recorrido recomendado --}}
    <section class="mt-12 rounded-3xl bg-white p-6 ring-1 ring-black/5 sm:p-8">
        <h2 class="text-2xl font-semibold tracking-tight">Recorrido recomendado (5 minutos)</h2>
        <p class="mt-1 text-[15px] text-slate-700">Siga los pasos en orden. Cada botón entra directo con la cuenta de prueba correcta.</p>

        <ol class="mt-6 space-y-6">
            <li class="grid gap-3 sm:grid-cols-[40px_1fr]">
                <span class="flex size-10 items-center justify-center rounded-full bg-[var(--brand-soft)] font-semibold text-[var(--brand)]">1</span>
                <div>
                    <p class="text-lg font-semibold">Pida una cita como cliente</p>
                    <p class="mt-1 text-[15px] text-slate-700">Entra a la app como Andrea (ella entra con su teléfono o DUI). Toque <strong>Reservar</strong> → elija <strong>Clínica Dental Sonrisa Plena</strong> → un servicio → un horario → <strong>Enviar solicitud de cita</strong>. Su cita queda <strong>«Esperando confirmación»</strong>: el cliente no puede confirmarla.</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">{!! $quick('cliente', 'Entrar como cliente (Andrea)') !!}</div>
                </div>
            </li>
            <li class="grid gap-3 sm:grid-cols-[40px_1fr]">
                <span class="flex size-10 items-center justify-center rounded-full bg-[var(--brand-soft)] font-semibold text-[var(--brand)]">2</span>
                <div>
                    <p class="text-lg font-semibold">Confirme la solicitud como negocio</p>
                    <p class="mt-1 text-[15px] text-slate-700">Entra como la dueña. En <strong>Lista de citas</strong> se abre la pestaña <strong>Por confirmar</strong> → abra la cita → <strong>Confirmar cita</strong> (o <strong>Rechazar solicitud</strong>). Al confirmar, a Andrea le llega el aviso y en su app dice <strong>«Confirmada por el negocio»</strong>. Para crear una cita usted mismo: <strong>Agenda → Nueva cita</strong> (o toque una hora en el calendario); esas citas nacen confirmadas.</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">{!! $quick('duena', 'Entrar como dueña de la clínica') !!}</div>
                </div>
            </li>
            <li class="grid gap-3 sm:grid-cols-[40px_1fr]">
                <span class="flex size-10 items-center justify-center rounded-full bg-[var(--brand-soft)] font-semibold text-[var(--brand)]">3</span>
                <div>
                    <p class="text-lg font-semibold">Revise los reportes y exporte a Excel</p>
                    <p class="mt-1 text-[15px] text-slate-700">Con la dueña: <strong>Inicio</strong> muestra las citas recuperadas, la demanda por día y hora, y el botón <strong>Reporte personalizado</strong>. En cada sección hay <strong>Exportar a Excel</strong>.</p>
                </div>
            </li>
            <li class="grid gap-3 sm:grid-cols-[40px_1fr]">
                <span class="flex size-10 items-center justify-center rounded-full bg-[var(--brand-soft)] font-semibold text-[var(--brand)]">4</span>
                <div>
                    <p class="text-lg font-semibold">Proponga un horario como profesional</p>
                    <p class="mt-1 text-[15px] text-slate-700">Entra como el Dr. Hernández. Solo ve su propia agenda. En <strong>Mi horario</strong> proponga un horario nuevo; después, como dueña, apruébelo en <strong>Solicitudes de horario</strong>.</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">{!! $quick('doctor', 'Entrar como profesional (Dr. Hernández)') !!}{!! $quick('recepcion', 'Entrar como recepcionista', 'secondary') !!}</div>
                </div>
            </li>
            <li class="grid gap-3 sm:grid-cols-[40px_1fr]">
                <span class="flex size-10 items-center justify-center rounded-full bg-[var(--brand-soft)] font-semibold text-[var(--brand)]">5</span>
                <div>
                    <p class="text-lg font-semibold">Vea todo como Escobar Net</p>
                    <p class="mt-1 text-[15px] text-slate-700">Entra al panel de administración: negocios, pagos, planes, paquetes de mensajes y bitácora. En <strong>Negocios</strong> → menú ⋮ puede registrar un pago, vender mensajes o entrar como el negocio para dar soporte.</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">{!! $quick('admin', 'Entrar como administrador') !!}</div>
                </div>
            </li>
        </ol>
    </section>

    {{-- Otros rubros --}}
    <section class="mt-8 rounded-3xl bg-white p-6 ring-1 ring-black/5 sm:p-8">
        <h2 class="text-2xl font-semibold tracking-tight">No solo clínicas: pruebe otros rubros</h2>
        <p class="mt-1 text-[15px] text-slate-700">Cada tipo de negocio reserva distinto. Abra la página pública (como cliente) y luego entre como dueño para confirmar.</p>
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ([
                ['Restaurante La Terraza', 'Reservar mesa: ¿cuántas personas? → día y hora. Se aparta la mesa más pequeña donde caben. También «Pedir para llevar».', 'la-terraza', 'restaurante', 'Entrar como dueña del restaurante'],
                ['Hostal Brisas del Mar', 'Hospedaje: fecha de entrada y salida, huéspedes → habitaciones libres con el total por noches.', 'brisas-del-mar', 'hostal', 'Entrar como dueño del hostal'],
                ['Canchas El Golazo', 'Alquiler por horas: tarifa (1 o 2 horas) → cancha → hora. Nunca se cruzan dos equipos.', 'canchas-el-golazo', 'canchas', 'Entrar como dueño de las canchas'],
                ['Pupusería La Esquina', 'Pedidos para recoger: menú con carrito → hora para recoger. El negocio confirma y avisa «su pedido está listo».', 'pupuseria-la-esquina', 'pupuseria', 'Entrar como dueña de la pupusería'],
            ] as [$name, $desc, $slug, $role, $label])
                <div class="rounded-2xl p-5 ring-1 ring-slate-200">
                    <p class="font-semibold">{{ $name }}</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $desc }}</p>
                    <div class="mt-4 grid gap-2">
                        <a href="{{ route('booking.show', $slug) }}" class="{{ $btn }} w-full bg-blue-700 text-white">Ver como cliente</a>
                        {!! $quick($role, $label, 'secondary') !!}
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Empezar de cero --}}
    <section class="mt-8 grid gap-4 sm:grid-cols-2">
        <div class="rounded-3xl bg-white p-6 ring-1 ring-black/5">
            <h2 class="text-xl font-semibold">Crear un negocio nuevo</h2>
            <p class="mt-1 text-[15px] text-slate-700">Como lo haría un cliente suyo: registro con 14 días gratis → elige el tipo de negocio → el asistente pide lo que corresponde (servicios, mesas, habitaciones, canchas o menú) → su enlace de reservas y su código QR.</p>
            <a href="{{ url('/app/register') }}" class="{{ $btn }} mt-4 w-full bg-ink text-white">Crear mi negocio</a>
        </div>
        <div class="rounded-3xl bg-white p-6 ring-1 ring-black/5">
            <h2 class="text-xl font-semibold">Instalar la app del cliente</h2>
            <p class="mt-1 text-[15px] text-slate-700">Abra <strong>{{ preg_replace('#^https?://#', '', url('/mi')) }}</strong> en el teléfono. En Android: menú ⋮ → <strong>Instalar app</strong>. En iPhone: Safari → Compartir → <strong>Agregar a inicio</strong>.</p>
            <a href="https://github.com/escobarnet-software/Aplicacion-agendar/releases/tag/app-cliente" class="{{ $btn }} mt-4 w-full bg-blue-700 text-white">Descargar app Android (APK)</a>
            <p class="mt-2 text-sm text-slate-600">Descargue <strong>puntual-cliente.apk</strong>, ábralo y permita instalar desde esta fuente cuando Android lo pida.</p>
            <a href="{{ route('client.login') }}" class="{{ $btn }} mt-3 w-full bg-white text-ink ring-1 ring-slate-200">Abrir la app del cliente en el navegador</a>
        </div>
    </section>

    <section class="mt-8 rounded-3xl bg-white p-6 ring-1 ring-black/5">
        <h2 class="text-xl font-semibold">Cuentas de prueba</h2>
        <p class="mt-1 text-[15px] text-slate-700">Todas usan la clave <code class="rounded bg-slate-100 px-1.5 py-0.5">password</code>.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[520px] text-left text-[15px]">
                <thead class="text-sm text-slate-600"><tr><th class="py-2 pr-4 font-medium">Quién</th><th class="py-2 pr-4 font-medium">Entra con</th><th class="py-2 font-medium">Entra en</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    <tr><td class="py-2.5 pr-4">Cliente (Andrea)</td><td class="py-2.5 pr-4">Teléfono 7123-4567 o DUI 01234567-8</td><td class="py-2.5">/mi</td></tr>
                    <tr><td class="py-2.5 pr-4">Dueña, clínica dental</td><td class="py-2.5 pr-4">duena@sonrisaplena.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Recepcionista</td><td class="py-2.5 pr-4">recepcion@sonrisaplena.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Profesional</td><td class="py-2.5 pr-4">jhernandez@sonrisaplena.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Dueño, barbería (en prueba)</td><td class="py-2.5 pr-4">kevin@elcortefino.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Restaurante La Terraza</td><td class="py-2.5 pr-4">gabriela@laterraza.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Hostal Brisas del Mar</td><td class="py-2.5 pr-4">roberto@brisasdelmar.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Canchas El Golazo</td><td class="py-2.5 pr-4">mario@elgolazo.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Pupusería La Esquina</td><td class="py-2.5 pr-4">marta@laesquina.test</td><td class="py-2.5">/app</td></tr>
                    <tr><td class="py-2.5 pr-4">Escobar Net</td><td class="py-2.5 pr-4">admin@escobarnet.test</td><td class="py-2.5">/admin</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
</body>
</html>
