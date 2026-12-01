<!doctype html>
<html lang="es" data-type="software" data-radius="soft" data-buttons="pill" data-motion>
<head>
@include('marketing.partials.head')
<title>{{ config('saas.name') }}: citas y recordatorios por WhatsApp para negocios de El Salvador</title>
<meta name="description" content="Página de reservas abierta las 24 horas y recordatorios por WhatsApp con botones de Confirmar y Cancelar, para clínicas, barberías y salones. Prueba gratis por 14 días.">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ config('saas.name') }}: citas por WhatsApp para clínicas y barberías">
<meta property="og:description" content="Sus clientes reservan en línea y confirman su cita con un toque en WhatsApp.">
<meta property="og:image" content="{{ asset('share.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="site-kind" content="software">
<meta name="page-type" content="software">
<link rel="stylesheet" href="/assets/ui/base.css">
<link rel="stylesheet" href="/assets/ui/window/fragment.css">
<link rel="stylesheet" href="/assets/ui/calendar/fragment.css">
<link rel="stylesheet" href="/assets/moments/counter-rolls/moment.css">
<script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
<script>document.documentElement.classList.add('mo-js');setTimeout(()=>document.documentElement.classList.add('mo-safe'),2500)</script>
<link rel="modulepreload" href="/assets/moments/moments.js">
<link rel="modulepreload" href="/assets/moments/lib.js">
<link rel="modulepreload" href="/assets/moments/counter-rolls/moment.js">
@include('pwa.head')
<style>
  /* --- Teléfono con la conversación de WhatsApp (hero) --- */
  .phone { position: relative; height: 100%; border-radius: var(--r-lg); background: #e7ded3; overflow: hidden; display: grid; grid-template-rows: auto 1fr; border: 1px solid color-mix(in oklab, var(--p-ink) 12%, transparent); }
  .phone__bar { display: flex; align-items: center; gap: 12px; padding: 14px 20px; background: #0b5c4a; color: #fff; }
  .phone__av { width: 36px; height: 36px; border-radius: 50%; background: #fff; display: grid; place-items: center; color: #0b5c4a; font-weight: 600; font-size: 14px; }
  .phone__name { font-weight: 500; font-size: 16px; line-height: 1.2; }
  .phone__name small { display: block; font-weight: 400; font-size: 13px; opacity: .85; }
  .phone__body { padding: 24px 20px; display: flex; flex-direction: column; gap: 12px; justify-content: flex-end; }
  .bubble { max-width: 86%; background: #fff; color: #111; border-radius: 12px; padding: 12px 14px; font-size: 15px; line-height: 1.5; box-shadow: 0 1px 0 rgba(0,0,0,.06); }
  .bubble time { display: block; text-align: right; font-size: 13px; color: #5d6670; margin-top: 4px; }
  .bubble--me { align-self: flex-end; background: #d6f5c9; }
  .bubble__btns { display: grid; gap: 1px; margin: 10px -14px -12px; border-top: 1px solid #e8eaed; }
  .bubble__btns span { display: block; text-align: center; padding: 10px; color: #0a7cff; font-weight: 500; font-size: 15px; background: #fff; }
  .bubble__btns span + span { border-top: 1px solid #e8eaed; }
  .bubble__btns span:last-child { border-radius: 0 0 12px 12px; }
  .bubble__btns .is-tapped { background: #eef6ff; }
  .hero-float { position: absolute; left: 24px; bottom: 24px; width: 300px; background: var(--p-bg); border: 1px solid color-mix(in oklab, var(--p-ink) 12%, transparent); border-radius: var(--r-md); padding: 16px 18px; display: grid; gap: 4px; }
  .hero-float b { font-weight: 500; font-size: 16px; }
  .hero-float .dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #16a34a; margin-right: 8px; }
  @media (max-width: 1023px) { .hero-float { display: none; } }
  @media (max-width: 639px) { .phone__body { padding: 16px 14px; } .bubble { font-size: 14px; } .phone__body .bubble:first-child { display: none; } }

  /* --- Página de reservas en el teléfono (sección reservas) --- */
  #reservas .booking-mock { background: #fff; border-radius: var(--r-lg); border: 1px solid color-mix(in oklab, var(--p-ink) 12%, transparent); padding: 24px; display: grid; gap: 16px; align-content: start; height: 100%; }
  .bm__head { display: flex; align-items: center; gap: 12px; }
  .bm__logo { width: 40px; height: 40px; border-radius: 12px; background: #0e7490; color: #fff; display: grid; place-items: center; font-weight: 600; }
  .bm__title { font-weight: 500; }
  .bm__sub { font-size: 14px; color: var(--p-muted); }
  .bm__days { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
  .bm__day { border: 1px solid #e2e5ea; border-radius: 12px; padding: 8px 0; text-align: center; font-size: 13px; color: var(--p-muted); }
  .bm__day b { display: block; font-size: 18px; color: var(--p-ink); font-weight: 500; }
  .bm__day.is-on { background: #0e7490; border-color: #0e7490; color: #e6f6fa; }
  .bm__day.is-on b { color: #fff; }
  .bm__slots { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
  .bm__slot { border: 1px solid #e2e5ea; border-radius: 10px; padding: 10px 0; text-align: center; font-size: 15px; font-variant-numeric: tabular-nums; }
  .bm__slot.is-on { border-color: #0e7490; box-shadow: inset 0 0 0 1px #0e7490; color: #0e7490; font-weight: 500; }
  .bm__cta { background: #0e7490; color: #fff; border-radius: 12px; padding: 14px; text-align: center; font-weight: 500; }
  .steps-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 0; }
  .steps-list li { display: grid; grid-template-columns: 40px 1fr; gap: 16px; padding: 20px 0; border-bottom: 1px solid color-mix(in oklab, var(--p-ink) 12%, transparent); }
  .steps-list li:first-child { padding-top: 0; }
  .steps-list b { display: block; font-weight: 500; font-size: 18px; margin-bottom: 4px; }

  /* --- Tarjetas de recordatorios --- */
  #recordatorios .panel { --p-h: 220px; }
  .mini-msg { background: #fff; border-radius: 12px; padding: 12px 14px; font-size: 14px; line-height: 1.5; color: #111; max-width: 300px; }
  .mini-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #fff; border-radius: 12px; padding: 12px 14px; font-size: 14px; width: min(320px, 100%); }
  .mini-chip { font-size: 13px; padding: 2px 10px; border-radius: 999px; background: #dcfce7; color: #14532d; font-weight: 500; white-space: nowrap; }
  .mini-chip--free { background: #dbeafe; color: #1e3a8a; }
  .mini-chip--warn { background: #fef3c7; color: #78350f; }
  .mini-msg--them { justify-self: end; background: #d6f5c9; }
  .support-mock { background: #e7ded3; height: auto; }
  .support-mock .mini-msg { max-width: 82%; }
  .close__word { line-height: 1.12; }
  .app > .app__pane--open > .ui-calendar { max-width: none; }
  @media (min-width: 640px) and (max-width: 1023px) { #precios { --h: 2; } }
  @media (max-width: 639px) { #reservas .bm__slots span:nth-child(n+7) { display: none; } #reservas .steps-list li { padding: 12px 0; } #reservas .booking-mock { gap: 12px; padding: 16px; } #reservas .steps-list li > span:last-child { font-size: 15px; } #reservas .steps-list li { grid-template-columns: 32px 1fr; } #reservas .bm__slots, #reservas .bm__days { display: none; } #precios .card--plan > p.muted { display: none; } #precios .card__points li:nth-child(n+3) { display: none; } #precios .card__points { margin-top: 12px; } }
  .mini-stack { display: grid; gap: 8px; justify-items: center; width: 100%; }
  @media (max-width: 639px) { #recordatorios .panel { --p-h: 170px; } }
  .app.ui { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); background: var(--u-bg); border: 1px solid var(--u-border); border-radius: var(--u-r); box-shadow: var(--u-shadow); }
  .app > .app__pane { position: relative; min-width: 0; min-height: 0; overflow: hidden; }
  .app > .app__pane + .app__pane { border-left: 1px solid var(--u-line); }
  .app > .app__pane > .ui-panel { width: 100%; border: 0; border-radius: 0; box-shadow: none; }
  .app > .app__pane::after { content: ""; position: absolute; inset: auto 0 0 0; height: 64px; background: linear-gradient(transparent, var(--u-bg)); pointer-events: none; }
  @media (min-width: 1024px) and (max-width: 1279px) { .app.ui { grid-template-columns: minmax(0, 4fr) minmax(0, 8fr); } }
  @media (max-width: 1023px) {
    .app.ui { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto minmax(0, 1fr); }
    .app > .app__pane--list { max-height: 252px; }
    .app > .app__pane--list::after { display: none; }
    .app .ui-win__side { display: none; }
    .app .ui-win__body { grid-template-columns: minmax(0, 1fr); }
    .app > .app__pane + .app__pane { border-left: 0; border-top: 1px solid var(--u-line); }
  }
  @media (max-width: 639px) {
    .app.ui { grid-template-rows: minmax(0, 1fr); }
    .app > .app__pane--list { display: none; }
    .app > .app__pane + .app__pane { border-top: 0; }
  }
  /* --- Pestañas de planes por tipo de negocio --- */
  .plan-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
  .plan-tabs button { flex: none; display: inline-flex; align-items: center; height: 44px; line-height: 1; white-space: nowrap; padding: 0 18px; border-radius: 999px; border: 1px solid var(--line); background: transparent; color: var(--muted); font: inherit; font-weight: 500; cursor: pointer; transition: background-color .2s var(--ease), color .2s var(--ease), border-color .2s var(--ease); }
  .plan-tabs button[aria-selected="true"] { background: var(--p-ink, currentColor); border-color: transparent; color: var(--p-bg, #fff); }
  @media (hover: hover) { .plan-tabs button[aria-selected="false"]:hover { color: inherit; border-color: var(--line-strong); } }
</style>
</head>
<body>
<!-- type: software
     deal: hero split, nav nav-centre (nav-cards dealt; sin fotografías, se reparte de nuevo a nav-centre), close close-word,
           footer footer-columns, rhythm space, buttons pill, mark: logo propio de la marca, grounds ninguno
     moments: counter-rolls en #precios (los precios reales de los planes) -->

<header class="nav nav--centre">
  <div class="wrap nav__bar">
    <a class="skip-link" href="#top">Ir al contenido</a>
    <a class="nav__logo" href="#top"><x-logo-mark :size="28" />{{ config('saas.name') }}</a>
    <nav class="nav__links" aria-label="Principal">
      <div class="nav__item"><a class="nav__link" href="#reservas">Reservas</a></div>
      <div class="nav__item"><a class="nav__link" href="#recordatorios">Recordatorios</a></div>
      <div class="nav__item"><a class="nav__link" href="#precios">Precios</a></div>
    </nav>
    <div class="nav__actions">
      @if (config('saas.demo'))<a class="nav__link" href="{{ route('demo') }}">Empiece aquí</a>@endif
      <a class="nav__link" href="{{ url('/app/login') }}">Entrar</a>
      <a class="btn btn--primary" href="{{ url('/app/register') }}">Empezar prueba gratis</a>
    </div>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menú">
      <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
    </button>
  </div>
</header>

<main id="top">
  <section class="hero hero--split" data-enter aria-labelledby="hero-h">
    <div class="wrap">
      <div class="hero-text grid hero-split">
        <div class="hero-copy span-5">
          <p class="hero-notice">14 días gratis, sin tarjeta @if (config('saas.demo'))· <a class="link" href="{{ route('demo') }}">¿Primera vez? Empiece aquí</a>@endif</p>
          <h1 id="hero-h">Citas por WhatsApp para clínicas y barberías</h1>
          <p class="t-lead">Sus clientes reservan en línea a cualquier hora. Un día antes les llega un recordatorio por WhatsApp con botones para confirmar o cancelar, y su agenda se actualiza sola.</p>
          <div class="btn-row">
            <a class="btn btn--primary" href="{{ url('/app/register') }}">Empezar prueba gratis<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg></a>
            <a class="btn btn--secondary" href="#precios">Ver precios</a>
          </div>
          <dl class="hero-facts">
            <div><dt>Desde</dt><dd>${{ (int) ($plans->first()?->monthly_price ?? 19) }} al mes</dd></div>
            <div><dt>Recordatorio</dt><dd>24 h antes</dd></div>
            <div><dt>Su número</dt><dd>WhatsApp propio</dd></div>
          </dl>
        </div>
        <div class="hero-visual span-6 start-7" style="position: relative">
          <div class="phone" role="img" aria-label="Conversación de WhatsApp: recordatorio de cita con botones Confirmar y Cancelar, y la respuesta del paciente">
            <div class="phone__bar"><span class="phone__av">SP</span><span class="phone__name">Clínica Dental Sonrisa Plena<small>Cuenta de empresa</small></span></div>
            <div class="phone__body">
              <div class="bubble">Hola María José, su cita en Clínica Dental Sonrisa Plena quedó reservada para el martes 8 de diciembre a las 9:00 a. m. (Limpieza dental).<time>lun. 4:12 p. m.</time></div>
              <div class="bubble">Hola María José, le recordamos su cita en Clínica Dental Sonrisa Plena mañana martes a las 9:00 a. m. con la Dra. Carolina Menjívar. ¿Nos confirma su asistencia?<time>lun. 9:00 a. m.</time>
                <div class="bubble__btns"><span class="is-tapped">Confirmar</span><span>Cancelar</span></div>
              </div>
              <div class="bubble bubble--me">Confirmar<time>lun. 9:03 a. m.</time></div>
              <div class="bubble">¡Gracias! Su cita quedó confirmada. Le esperamos.<time>lun. 9:03 a. m.</time></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section" id="agenda" aria-labelledby="agenda-h">
    <div class="wrap">
      <div class="grid section-head--row">
        <h2 class="span-5" id="agenda-h">La agenda de todo su equipo en una pantalla</h2>
        <p class="span-6 start-7">Una columna por profesional, colores por persona y cada cita con su estado: pendiente, confirmada por WhatsApp, atendida o no asistió. Mueva una cita arrastrándola; el sistema no deja dos citas a la misma hora.</p>
      </div>
      <div class="ui app fill" role="img" aria-label="Ventana de la agenda: citas del día con su estado y el calendario de diciembre" data-ui-pause-host style="margin-top: var(--s-7)">
        <div class="app__pane app__pane--list">
          <div class="ui ui-panel ui-win" data-ui="window" data-open="Pendiente" data-work="Por confirmar" data-done="Confirmada">
            <div class="ui-win__bar">
              <span class="ui-dots" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ui-win__crumb">Agenda <i>/</i> <b>Hoy</b></span>
              <span class="ui-spacer"></span>
              <span class="ui-win__search" aria-hidden="true"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3"/></svg><span class="ui-win__ph">Buscar</span></span>
            </div>
            <div class="ui-win__body">
              <nav class="ui-win__side" aria-hidden="true">
                <span class="ui-win__nav is-on">Hoy<em>14</em></span>
                <span class="ui-win__nav">Sin confirmar<em>3</em></span>
                <span class="ui-win__nav">Clientes</span>
                <span class="ui-win__nav">Servicios</span>
                <span class="ui-win__label">Equipo</span>
                <span class="ui-win__nav"><span class="ui-win__hash">●</span>Menjívar</span>
                <span class="ui-win__nav"><span class="ui-win__hash">●</span>Hernández</span>
                <span class="ui-win__nav"><span class="ui-win__hash">●</span>Portillo</span>
              </nav>
              <div class="ui-win__main">
                <div class="ui-win__cols" aria-hidden="true"><span>Cliente</span><span>Servicio</span><span>Estado</span><span>Hora</span></div>
                <ul class="ui-win__rows">
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">MJ</span><span class="ui-win__who">María José Rivas</span><span class="ui-win__sub">Limpieza dental · Dra. Menjívar</span><span class="ui-win__st is-done" data-st>Confirmada</span><span class="ui-win__age">9:00</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">CA</span><span class="ui-win__who">Carlos Alberto López</span><span class="ui-win__sub">Control de ortodoncia · Dr. Hernández</span><span class="ui-win__st is-done" data-st>Confirmada</span><span class="ui-win__age">9:30</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">EY</span><span class="ui-win__who">Evelyn Yamileth Cruz</span><span class="ui-win__sub">Resina · Dra. Portillo</span><span class="ui-win__st" data-st>Pendiente</span><span class="ui-win__age">10:00</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="2">JA</span><span class="ui-win__who">Jorge Antonio Mejía</span><span class="ui-win__sub">Consulta y diagnóstico · Dra. Menjívar</span><span class="ui-win__st is-you" data-st>Por confirmar</span><span class="ui-win__age">10:45</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="5">FA</span><span class="ui-win__who">Fátima Alejandra Orellana</span><span class="ui-win__sub">Blanqueamiento · Dra. Portillo</span><span class="ui-win__st is-done" data-st>Confirmada</span><span class="ui-win__age">11:15</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">LF</span><span class="ui-win__who">Luis Fernando Ayala</span><span class="ui-win__sub">Extracción simple · Dr. Hernández</span><span class="ui-win__st" data-st>Pendiente</span><span class="ui-win__age">2:00</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">WC</span><span class="ui-win__who">Wendy Carolina Flores</span><span class="ui-win__sub">Limpieza dental · Dra. Menjívar</span><span class="ui-win__st is-done" data-st>Confirmada</span><span class="ui-win__age">2:45</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">RE</span><span class="ui-win__who">Ricardo Ernesto Campos</span><span class="ui-win__sub">Consulta y diagnóstico · Dr. Hernández</span><span class="ui-win__st" data-st>Pendiente</span><span class="ui-win__age">3:30</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="2">SV</span><span class="ui-win__who">Sofía Valeria Romero</span><span class="ui-win__sub">Resina · Dra. Portillo</span><span class="ui-win__st is-done" data-st>Confirmada</span><span class="ui-win__age">4:15</span></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
        <div class="app__pane app__pane--open" data-ui-loop>
          <div class="ui ui-panel ui-calendar" data-ui="calendar" data-start="7" data-end="12" data-month="dic">
            <div class="ui-cal__head">
              <div class="ui-cal__month">Diciembre <span>2026</span></div>
              <span class="ui-spacer"></span>
              <span class="ui-chip ui-chip--plain ui-chip--ink" data-cal-range>7 – 12 dic</span>
            </div>
            <div class="ui-cal__dow" aria-hidden="true"><span>Lu</span><span>Ma</span><span>Mi</span><span>Ju</span><span>Vi</span><span>Sá</span><span>Do</span></div>
            <div class="ui-cal__days">
              <span class="ui-cal__d is-out"><b>30</b></span><span class="ui-cal__d" data-d="1"><b>1</b></span><span class="ui-cal__d" data-d="2"><b>2</b></span><span class="ui-cal__d" data-d="3"><b>3</b></span><span class="ui-cal__d" data-d="4"><b>4</b></span><span class="ui-cal__d" data-d="5"><b>5</b></span><span class="ui-cal__d" data-d="6"><b>6</b></span>
              <span class="ui-cal__d is-start is-today" data-d="7"><b>7</b></span><span class="ui-cal__d is-in" data-d="8"><b>8</b></span><span class="ui-cal__d is-in" data-d="9"><b>9</b></span><span class="ui-cal__d is-in" data-d="10"><b>10</b></span><span class="ui-cal__d is-in" data-d="11"><b>11</b></span><span class="ui-cal__d is-end" data-d="12"><b>12</b></span><span class="ui-cal__d" data-d="13"><b>13</b></span>
              <span class="ui-cal__d" data-d="14"><b>14</b></span><span class="ui-cal__d" data-d="15"><b>15</b></span><span class="ui-cal__d" data-d="16"><b>16</b></span><span class="ui-cal__d" data-d="17"><b>17</b></span><span class="ui-cal__d" data-d="18"><b>18</b></span><span class="ui-cal__d" data-d="19"><b>19</b></span><span class="ui-cal__d" data-d="20"><b>20</b></span>
              <span class="ui-cal__d" data-d="21"><b>21</b></span><span class="ui-cal__d" data-d="22"><b>22</b></span><span class="ui-cal__d" data-d="23"><b>23</b></span><span class="ui-cal__d" data-d="24"><b>24</b></span><span class="ui-cal__d is-mark" data-d="25"><b>25</b></span><span class="ui-cal__d" data-d="26"><b>26</b></span><span class="ui-cal__d" data-d="27"><b>27</b></span>
              <span class="ui-cal__d" data-d="28"><b>28</b></span><span class="ui-cal__d" data-d="29"><b>29</b></span><span class="ui-cal__d" data-d="30"><b>30</b></span><span class="ui-cal__d" data-d="31"><b>31</b></span><span class="ui-cal__d is-out"><b>1</b></span><span class="ui-cal__d is-out"><b>2</b></span><span class="ui-cal__d is-out"><b>3</b></span>
            </div>
            <div class="ui-cal__events">
              <div class="ui-cal__ev" data-ev="7"><span class="ui-cal__date"><b>7</b><i>dic</i></span><span class="ui-cal__evtext"><span class="ui-cal__evtitle">14 citas, 11 confirmadas</span><span class="ui-cal__evsub">3 esperan respuesta por WhatsApp</span></span></div>
              <div class="ui-cal__ev" data-ev="10"><span class="ui-cal__date"><b>10</b><i>dic</i></span><span class="ui-cal__evtext"><span class="ui-cal__evtitle">Dra. Portillo de congreso</span><span class="ui-cal__evsub">Sus horarios no se ofrecen para reservar</span></span></div>
              <div class="ui-cal__ev" data-ev="25"><span class="ui-cal__date"><b>25</b><i>dic</i></span><span class="ui-cal__evtext"><span class="ui-cal__evtitle">Navidad: clínica cerrada</span><span class="ui-cal__evsub">Cierre de todo el negocio</span></span></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section" id="reservas" aria-labelledby="reservas-h">
    <div class="wrap">
      <div class="grid">
        <div class="span-5 stack-6">
          <div class="section-head">
            <h2 id="reservas-h">Su página de reservas, abierta las 24 horas</h2>
            <p class="t-lead">Comparta su enlace en Instagram y WhatsApp, o imprima el código QR para recepción. Solo aparecen horarios que de verdad están libres.</p>
          </div>
          <ol class="steps-list">
            <li><span class="step-num">1</span><span><b>Elige el servicio</b>Con duración y precio en dólares.</span></li>
            <li><span class="step-num">2</span><span><b>Elige quién le atiende</b>O «cualquiera», y el sistema reparte las citas.</span></li>
            <li><span class="step-num">3</span><span><b>Elige el día y la hora</b>Respetando horarios, almuerzos y feriados.</span></li>
            <li><span class="step-num">4</span><span><b>Deja su nombre y WhatsApp</b>Y recibe la confirmación al instante.</span></li>
          </ol>
        </div>
        <div class="span-6 start-7">
          <div class="booking-mock" role="img" aria-label="Página de reservas en el celular: días de la semana y horarios disponibles">
            <div class="bm__head"><span class="bm__logo">SP</span><span><span class="bm__title">Clínica Dental Sonrisa Plena</span><br><span class="bm__sub">Limpieza dental · 45 min · $35.00</span></span></div>
            <div class="bm__days">
              <span class="bm__day">lun<b>7</b></span><span class="bm__day is-on">mar<b>8</b></span><span class="bm__day">mié<b>9</b></span><span class="bm__day">jue<b>10</b></span><span class="bm__day">vie<b>11</b></span>
            </div>
            <div class="bm__slots">
              <span class="bm__slot">8:00</span><span class="bm__slot">8:45</span><span class="bm__slot is-on">9:30</span>
              <span class="bm__slot">10:15</span><span class="bm__slot">11:00</span><span class="bm__slot">2:00</span>
              <span class="bm__slot">2:45</span><span class="bm__slot">3:30</span><span class="bm__slot">4:15</span>
            </div>
            <span class="bm__cta">Reservar martes 8 a las 9:30 a. m.</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section g2" id="recordatorios" aria-labelledby="recordatorios-h">
    <div class="wrap">
      <div class="group">
        <div class="section-head">
          <h2 id="recordatorios-h">Recordatorios que bajan las inasistencias</h2>
          <p class="t-lead measure">Los mensajes salen desde el número de WhatsApp de su negocio, con plantillas aprobadas por Meta.</p>
        </div>
        <div class="grid" style="margin-top: var(--s-7)">
          <article class="card card--open span-6">
            <div class="panel"><div class="mini-stack"><div class="mini-msg">¿Nos confirma su asistencia mañana a las 9:00 a. m.?</div><div class="mini-row"><span>Respuesta</span><span class="mini-chip">Confirmar</span></div></div></div>
            <h3 class="t-card">Confirma con un toque</h3>
            <p>Un día antes, el cliente toca Confirmar y la cita cambia a confirmada en su agenda.</p>
          </article>
          <article class="card card--open span-6">
            <div class="panel"><div class="mini-stack"><div class="mini-row"><span>9:30 a. m. · Dr. Hernández</span><span class="mini-chip mini-chip--free">Libre otra vez</span></div><div class="mini-row"><span>Cancelada por WhatsApp</span><span class="t-small muted">hace 2 min</span></div></div></div>
            <h3 class="t-card">Libera el horario si cancela</h3>
            <p>Si toca Cancelar, el espacio vuelve a la página de reservas para otra persona.</p>
          </article>
        </div>
      </div>
      <div class="group">
        <div class="grid">
          <article class="card card--open span-6">
            <div class="panel"><div class="mini-stack"><div class="mini-msg">Su cita es hoy a las 3:30 p. m. Le esperamos en Col. Escalón.</div></div></div>
            <h3 class="t-card">Avisa otra vez 2 horas antes</h3>
            <p>Un segundo recordatorio opcional para quienes reservan con varios días de anticipación.</p>
          </article>
          <article class="card card--open span-6">
            <div class="panel"><div class="mini-stack"><div class="mini-row"><span>Mensajes de diciembre</span><span class="mini-chip mini-chip--warn">812 de 1,000</span></div><div class="mini-row"><span>Aviso enviado al dueño</span><span class="t-small muted">al llegar al 80 %</span></div></div></div>
            <h3 class="t-card">Aviso al usar el 80 % del plan</h3>
            <p>Le avisamos al usar el 80 % del plan; si WhatsApp falla, la cita se guarda igual.</p>
          </article>
        </div>
      </div>
    </div>
  </section>

  <section class="section" id="precios" aria-labelledby="precios-h" style="--hm: 2">
    <div class="wrap">
      <div class="section-head">
        <h2 id="precios-h">Un plan para cada tipo de negocio</h2>
        <p class="t-lead">Precios en dólares, sin contrato. Pruebe gratis {{ config('saas.trial_days') }} días, sin tarjeta.</p>
      </div>
      @php
        $groups = collect(\App\Enums\BookingMode::cases())
          ->map(fn ($m) => ['mode' => $m, 'plans' => $plans->filter(fn ($p) => $p->supportsMode($m))->values()])
          ->filter(fn ($g) => $g['plans']->isNotEmpty())->values();
        $unit = fn ($m, $n) => match ($m) {
          \App\Enums\BookingMode::Tables => $n.' mesas',
          \App\Enums\BookingMode::Spaces => $n.' espacios',
          \App\Enums\BookingMode::Stays => $n.' habitaciones',
          \App\Enums\BookingMode::Orders => null,
          default => $n.' '.($n === 1 ? 'profesional' : 'profesionales'),
        };
        $tabNames = [
          'citas' => 'Clínicas y servicios', 'mesas' => 'Restaurantes', 'pedidos' => 'Comida para llevar',
          'espacios' => 'Canchas y salones', 'hospedaje' => 'Hoteles y hostales',
        ];
      @endphp
      <div class="plan-tabs" role="tablist" aria-label="Tipo de negocio" style="margin-top: var(--s-6)">
        @foreach ($groups as $g)
          <button type="button" role="tab" id="tab-{{ $g['mode']->value }}" aria-controls="planes-{{ $g['mode']->value }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-plan-tab="{{ $g['mode']->value }}">{{ $tabNames[$g['mode']->value] }}</button>
        @endforeach
      </div>
      @foreach ($groups as $g)
        <div class="grid" id="planes-{{ $g['mode']->value }}" role="tabpanel" aria-labelledby="tab-{{ $g['mode']->value }}" style="margin-top: var(--s-6)" @unless ($loop->first) hidden @endunless>
          @foreach ($g['plans'] as $plan)
            <article @class(['card card--plan span-4', 'is-featured' => $plan->is_featured])>
              <h3 class="t-card">Plan {{ $plan->name }}</h3>
              <p class="muted">{{ $plan->description }}</p>
              <p class="price"><span class="t-stat">{{ $plan->formattedPrice() }}</span> <span class="muted">al mes</span></p>
              <a @class(['btn', 'btn--primary' => $plan->is_featured, 'btn--secondary' => ! $plan->is_featured]) href="{{ url('/app/register') }}">Probar {{ $plan->name }}</a>
              <ul class="card__points">
                <li>{{ collect([$unit($g['mode'], $plan->max_staff), number_format($plan->max_messages_per_month).' mensajes al mes'])->filter()->implode(' y ') }}</li>
                @foreach (array_slice($plan->features ?? [], 0, 3) as $feature)
                  <li>{{ $feature }}</li>
                @endforeach
              </ul>
            </article>
          @endforeach
        </div>
      @endforeach
      <script>
        document.querySelectorAll('[data-plan-tab]').forEach((tab) => tab.addEventListener('click', () => {
          document.querySelectorAll('[data-plan-tab]').forEach((t) => {
            const on = t === tab;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            document.getElementById('planes-' + t.dataset.planTab).hidden = !on;
          });
        }));
      </script>
    </div>
  </section>

  <section class="section" id="preguntas" aria-labelledby="preguntas-h">
    <div class="wrap">
      <div class="grid">
        <div class="span-5 stack-6">
          <div class="section-head">
            <h2 id="preguntas-h">Preguntas sobre WhatsApp y pagos</h2>
            <p class="t-lead">Si su duda no está aquí, escríbanos por WhatsApp y le responde una persona de {{ config('saas.company') }}.</p>
          </div>
          <div class="ui booking-mock support-mock" role="img" aria-label="Conversación de soporte por WhatsApp con Escobar Net">
            <div class="mini-msg">¿Me ayudan a conectar el número de la clínica?</div>
            <div class="mini-msg mini-msg--them">Claro. Le compartimos pantalla y lo dejamos listo en una llamada de 15 minutos.</div>
          </div>
        </div>
        <div class="span-6 start-7 faq">
          <div><h3 class="t-card">Cuenta de WhatsApp Business</h3><p>Necesita el número de su negocio conectado a WhatsApp Cloud API de Meta. Le guiamos paso a paso y los mensajes salen con su nombre.</p></div>
          <div><h3 class="t-card">{{ config('saas.grace_days') }} días de gracia al vencer el plan</h3><p>Tiene {{ config('saas.grace_days') }} días de gracia. Después el panel queda en solo lectura y nunca borramos su información.</p></div>
          <div><h3 class="t-card">Pago mensual por transferencia</h3><p>Transferencia o efectivo, mes a mes. Activamos su plan el mismo día que confirmamos el pago.</p></div>
          <div><h3 class="t-card">Uso desde el celular</h3><p>El panel y la página de reservas se instalan en el celular como una aplicación, con su propio ícono.</p></div>
          <div><h3 class="t-card">Cambio de plan en cualquier mes</h3><p>Suba o baje de plan cuando quiera; el cambio se aplica desde su siguiente pago.</p></div>
          <div><h3 class="t-card">Datos de sus pacientes</h3><p>Cada negocio ve solo su información. Los tokens de WhatsApp se guardan cifrados y hacemos copias de seguridad diarias.</p></div>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="footer closing" id="contact" aria-labelledby="close-h">
  <div class="wrap">
    <div class="closing__cta close--word">
      <div class="section-head--split">
        <div><h2 id="close-h">Pruebe {{ config('saas.name') }} gratis por {{ config('saas.trial_days') }} días</h2><p class="t-lead">Configure su agenda en 10 minutos y comparta su enlace hoy mismo.</p></div>
        <a class="btn btn--primary" href="{{ url('/app/register') }}">Empezar prueba gratis<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg></a>
      </div>
      <p class="close__word" aria-hidden="true">{{ config('saas.name') }}</p>
    </div>
    <div class="closing__links">
      <div class="grid">
        <div class="span-4 stack-4">
          <a class="nav__logo" href="#top"><x-logo-mark :size="28" />{{ config('saas.name') }}</a>
          <p class="footer__lede">Agenda de citas con recordatorios por WhatsApp para negocios de El Salvador. Un producto de {{ config('saas.company') }}.</p>
        </div>
        <div class="span-2 footer__col"><h3>Producto</h3><ul><li><a href="#agenda">Agenda</a></li><li><a href="#reservas">Reservas</a></li><li><a href="#recordatorios">Recordatorios</a></li></ul></div>
        <div class="span-2 footer__col"><h3>Planes</h3><ul><li><a href="#precios">Precios</a></li><li><a href="#preguntas">Preguntas</a></li></ul></div>
        <div class="span-2 footer__col"><h3>Cuenta</h3><ul><li><a href="{{ url('/app/login') }}">Entrar</a></li><li><a href="{{ url('/app/register') }}">Crear cuenta</a></li></ul></div>
        <div class="span-2 footer__col"><h3>Legal</h3><ul><li><a href="{{ route('legal.privacy') }}">Privacidad</a></li><li><a href="{{ route('legal.terms') }}">Términos</a></li></ul></div>
      </div>
      <div class="footer__legal">
        <span>&copy; {{ now()->year }} {{ config('saas.company') }}</span>
        <div class="socials"></div>
        <span class="t-small muted">WhatsApp es una marca de Meta Platforms.</span>
      </div>
    </div>
  </div>
</footer>

<nav class="actionbar" aria-label="Acciones rápidas">
  <a class="btn btn--primary" href="{{ url('/app/register') }}">Empezar prueba gratis</a>
</nav>

<script type="module" src="/assets/system.js"></script>
<script type="module" src="/assets/motion/motion.js"></script>
<script type="module" src="/assets/layout/layout.js"></script>
<script type="module" src="/assets/ui/ui.js"></script>
</body>
</html>
