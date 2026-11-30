<?php

namespace App\Filament\Admin\Actions;

use App\Models\Business;
use App\Models\MessageLog;
use App\Models\SubscriptionPayment;
use App\Services\PlanLimitService;
use App\Services\SubscriptionService;
use App\Support\Excel\ExcelReport;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/** Exportaciones a Excel del panel de súper administrador. */
class AdminExportAction
{
    protected static function make(string $name, string $file, \Closure $report): Action
    {
        return Action::make($name)
            ->label('Exportar a Excel')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(fn () => $report()->download($file.'-'.now('America/El_Salvador')->format('Y-m-d').'.xlsx'));
    }

    public static function businesses(): Action
    {
        return static::make('exportBusinesses', 'negocios', function () {
            $subs = app(SubscriptionService::class);
            $limits = app(PlanLimitService::class);

            return ExcelReport::make('Negocios de la plataforma', config('saas.company'))
                ->columns([
                    'name' => ['Negocio', 'text', 30], 'type' => ['Tipo', 'text', 18], 'owner' => ['Dueño', 'text', 28],
                    'phone' => ['Teléfono', 'text', 12], 'department' => ['Departamento', 'text', 16], 'plan' => ['Plan', 'text', 12],
                    'state' => ['Estado', 'text', 20], 'until' => ['Acceso hasta', 'date'], 'extra' => ['Prof. extra', 'int', 11],
                    'monthly' => ['Total mensual', 'money', 14], 'created' => ['Alta', 'date'],
                ])
                ->rows(Business::with(['plan', 'owner'])->orderBy('name')->get()->map(fn (Business $b) => [
                    'name' => $b->name, 'type' => $b->type?->getLabel(), 'owner' => $b->owner?->email, 'phone' => Phone::display($b->phone),
                    'department' => $b->department, 'plan' => $b->plan?->name, 'state' => $b->subscriptionState()->getLabel(),
                    'until' => $subs->accessEndsAt($b) ? CarbonImmutable::instance($subs->accessEndsAt($b)) : null,
                    'extra' => $b->extra_staff, 'monthly' => $limits->monthlyTotal($b), 'created' => CarbonImmutable::instance($b->created_at),
                ]))
                ->sheetPerMonth('created');
        });
    }

    public static function payments(): Action
    {
        return static::make('exportPayments', 'pagos', fn () => ExcelReport::make('Pagos recibidos', config('saas.company'))
            ->columns([
                'date' => ['Registrado', 'date'], 'business' => ['Negocio', 'text', 30], 'plan' => ['Plan', 'text', 12],
                'from' => ['Desde', 'date'], 'to' => ['Hasta', 'date'], 'method' => ['Método', 'text', 14],
                'reference' => ['Referencia', 'text', 18], 'amount' => ['Monto', 'money'],
            ])
            ->rows(SubscriptionPayment::with(['business', 'plan'])->orderBy('created_at')->get()->map(fn ($p) => [
                'date' => CarbonImmutable::instance($p->created_at), 'business' => $p->business?->name, 'plan' => $p->plan?->name,
                'from' => CarbonImmutable::instance($p->period_start), 'to' => CarbonImmutable::instance($p->period_end),
                'method' => $p->method?->getLabel(), 'reference' => $p->reference, 'amount' => $p->amount,
            ]))
            ->sheetPerMonth('date'));
    }

    public static function messages(): Action
    {
        return static::make('exportMessages', 'mensajes-whatsapp', fn () => ExcelReport::make('Mensajes de WhatsApp', config('saas.company'))
            ->columns([
                'date' => ['Fecha', 'datetime'], 'business' => ['Negocio', 'text', 28], 'template' => ['Mensaje', 'text', 22],
                'direction' => ['Sentido', 'text', 10], 'status' => ['Estado', 'text', 18], 'charged' => ['Cobrado a', 'text', 14],
                'cost' => ['Costo estimado', 'money', 14], 'error' => ['Error', 'text', 34],
            ])
            ->rows(MessageLog::with('business')->where('created_at', '>=', now()->subMonths(12))->orderBy('created_at')->get()->map(fn ($m) => [
                'date' => CarbonImmutable::instance($m->created_at), 'business' => $m->business?->name, 'template' => $m->template?->getLabel(),
                'direction' => $m->direction === 'in' ? 'Entrante' : 'Saliente', 'status' => $m->status?->getLabel(),
                'charged' => $m->charged_to, 'cost' => $m->estimated_cost, 'error' => $m->error,
            ]))
            ->sheetPerMonth('date'));
    }
}
