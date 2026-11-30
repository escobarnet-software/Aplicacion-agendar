<?php

namespace App\Providers;

use App\Billing\ManualGateway;
use App\Billing\PaymentGateway;
use App\Database\UtcPostgresConnection;
use App\Messaging\MessagingManager;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\CurrentBusiness;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentBusiness::class);

        Connection::resolverFor('pgsql', fn ($pdo, $database, $prefix, $config) => new UtcPostgresConnection($pdo, $database, $prefix, $config));
        $this->app->singleton(MessagingManager::class);
        $this->app->bind(PaymentGateway::class, ManualGateway::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('es');
        CarbonImmutable::setLocale('es');

        // Las fechas se guardan en UTC y se muestran en hora de El Salvador.
        FilamentTimezone::set('America/El_Salvador');

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // El súper administrador puede todo (soporte).
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);

        $this->configureRateLimiting();
        $this->registerAuditListeners();
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('booking', fn (Request $request) => [
            Limit::perMinute(8)->by('booking:'.$request->ip()),
            Limit::perHour(40)->by('booking-h:'.$request->ip()),
        ]);

        RateLimiter::for('whatsapp-webhook', fn (Request $request) => Limit::perMinute(600)->by($request->ip()));

        RateLimiter::for('manage-appointment', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }

    protected function registerAuditListeners(): void
    {
        Event::listen(EnterImpersonation::class, function (EnterImpersonation $event): void {
            app(AuditLogger::class)->log('soporte.entrar_como', $event->impersonated, [
                'administrador' => $event->impersonator->email,
                'usuario' => $event->impersonated->email,
            ], $event->impersonated->business);
        });

        Event::listen(LeaveImpersonation::class, function (LeaveImpersonation $event): void {
            app(AuditLogger::class)->log('soporte.salir', $event->impersonated, [
                'administrador' => $event->impersonator->email,
            ], $event->impersonated?->business);
        });
    }
}
