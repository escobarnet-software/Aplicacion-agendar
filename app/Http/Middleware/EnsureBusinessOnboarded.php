<?php

namespace App\Http\Middleware;

use App\Filament\App\Pages\Onboarding;
use App\Models\Business;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lleva al dueño al asistente de configuración inicial hasta que lo complete. */
class EnsureBusinessOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();
        $user = $request->user();

        if (
            $tenant instanceof Business
            && $tenant->onboarded_at === null
            && $user?->isOwner()
            && $request->isMethod('GET')
            && ! $request->routeIs(Onboarding::getRouteName())
        ) {
            return redirect(Onboarding::getUrl());
        }

        return $next($request);
    }
}
