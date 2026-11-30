<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Support\CurrentBusiness;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Fija el negocio activo del panel para el Global Scope. */
class SetCurrentBusiness
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant instanceof Business) {
            app(CurrentBusiness::class)->set($tenant);
        }

        return $next($request);
    }
}
