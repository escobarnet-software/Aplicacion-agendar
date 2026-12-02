<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Widgets\AtRiskBusinesses;
use App\Filament\Admin\Widgets\PlatformStats;
use App\Filament\Shared\Pages\UnifiedLogin;
use App\Http\Middleware\PanelAuthenticate;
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

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->login(UnifiedLogin::class)
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn () => session('restricted')
                ? new HtmlString('<p role="alert" style="margin-bottom:1rem;padding:.75rem 1rem;border-radius:.75rem;background:#fef2f2;color:#991b1b;font-size:.875rem">'.e(session('restricted')).'</p>')
                : '')
            ->brandName(config('saas.name').' · Admin')
            ->brandLogo(fn () => view('filament.brand', ['suffix' => 'Admin']))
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
            ->navigationGroups([
                NavigationGroup::make('Clientes'),
                NavigationGroup::make('Usuarios'),
                NavigationGroup::make('Operación'),
                NavigationGroup::make('Facturación'),
                NavigationGroup::make('Sistema'),
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->pages([Dashboard::class])
            ->widgets([
                PlatformStats::class,
                AtRiskBusinesses::class,
            ])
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
            ->authMiddleware([
                PanelAuthenticate::class,
            ]);
    }
}
