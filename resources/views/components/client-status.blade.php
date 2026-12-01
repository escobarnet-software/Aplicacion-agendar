@props(['status', 'hint' => false])
@php($s = $status)
<span {{ $attributes->class([
    'inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1 text-[13px] font-medium',
    'bg-amber-50 text-amber-900' => $s === \App\Enums\AppointmentStatus::Pending,
    'bg-emerald-50 text-emerald-900' => in_array($s, [\App\Enums\AppointmentStatus::Confirmed, \App\Enums\AppointmentStatus::Completed], true),
    'bg-slate-100 text-slate-700' => in_array($s, [\App\Enums\AppointmentStatus::Cancelled, \App\Enums\AppointmentStatus::NoShow], true),
]) }}>
    <span @class(['size-1.5 rounded-full', 'bg-amber-500' => $s === \App\Enums\AppointmentStatus::Pending, 'bg-emerald-500' => $s === \App\Enums\AppointmentStatus::Confirmed, 'bg-current opacity-50' => ! in_array($s, [\App\Enums\AppointmentStatus::Pending, \App\Enums\AppointmentStatus::Confirmed], true)]) aria-hidden="true"></span>
    {{ $s->clientLabel() }}
</span>
@if ($hint && $s->clientHint())
    <p class="mt-2 text-sm text-slate-600">{{ $s->clientHint() }}</p>
@endif
