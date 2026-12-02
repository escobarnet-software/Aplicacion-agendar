<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\Auth\RegisterBusiness;
use App\Filament\App\Pages\Dashboard;
use App\Filament\App\Widgets\BusinessStats;
use App\Filament\App\Widgets\DemandOverview;
use App\Filament\App\Widgets\NoShowTrendChart;
use App\Filament\App\Widgets\RecoveredAppointments;
use App\Filament\App\Widgets\RevenueByServiceChart;
use App\Filament\App\Widgets\TodayAppointments;
use App\Filament\Shared\Pages\UnifiedLogin;
use App\Http\Middleware\EnsureBusinessOnboarded;
use App\Http\Middleware\EnsureFullName;
use App\Http\Middleware\PanelAuthenticate;
use App\Http\Middleware\SetCurrentBusiness;
use App\Models\Business;
use App\Support\LocalAvatarProvider;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->login(UnifiedLogin::class)
            ->registration(RegisterBusiness::class)
            ->passwordReset()
            ->emailVerification()
            ->profile(isSimple: false)
            ->tenant(Business::class, slugAttribute: 'slug')
            ->brandName(config('saas.name'))
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('icons/favicon-32.png'))
            ->colors([
                'primary' => Color::Blue,
                'gray' => Color::Slate,
            ])
            ->font('Inter')
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->viteTheme('resources/css/filament/app/theme.css')
            ->darkMode()
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->unsavedChangesAlerts()
            ->navigationGroups([
                NavigationGroup::make('Agenda'),
                NavigationGroup::make('Mi negocio'),
                NavigationGroup::make('Cuenta'),
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([Dashboard::class])
            ->widgets([
                RecoveredAppointments::class,
                BusinessStats::class,
                DemandOverview::class,
                RevenueByServiceChart::class,
                NoShowTrendChart::class,
                TodayAppointments::class,
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('pwa.head', ['context' => 'panel']))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn () => session('restricted')
                ? new HtmlString('<p role="alert" style="margin-bottom:1rem;padding:.75rem 1rem;border-radius:.75rem;background:#fef2f2;color:#991b1b;font-size:.875rem">'.e(session('restricted')).'</p>')
                : '')
            ->renderHook(PanelsRenderHook::BODY_START, fn () => view('filament.app.subscription-banner'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->tenantMiddleware([
                SetCurrentBusiness::class,
                EnsureFullName::class,
                EnsureBusinessOnboarded::class,
            ], isPersistent: true)
            ->authMiddleware([
                PanelAuthenticate::class,
            ]);
    }
}
