<?php

namespace App\Http\Middleware;

use App\Filament\App\Pages\CompleteName;
use App\Support\FullName;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Quien tenga un apodo o un nombre incompleto debe completarlo antes de usar el panel. */
class EnsureFullName
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && ! $user->isSuperAdmin()
            && ! app('impersonate')->isImpersonating()
            && ! FullName::isValid($user->name)
            && $request->isMethod('GET')
            && ! $request->routeIs(CompleteName::getRouteName())
        ) {
            return redirect(CompleteName::getUrl());
        }

        return $next($request);
    }
}
