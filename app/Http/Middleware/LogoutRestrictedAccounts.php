<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Si el administrador restringe o banea a alguien, su sesión abierta se cierra en el siguiente clic. */
class LogoutRestrictedAccounts
{
    public function handle(Request $request, Closure $next): Response
    {
        // Las peticiones internas de Livewire se dejan pasar: la próxima página cierra la sesión.
        if ($request->hasHeader('X-Livewire')) {
            return $next($request);
        }

        foreach (['web' => '/app/login', 'client' => '/mi/entrar'] as $guard => $login) {
            $user = Auth::guard($guard)->user();

            if ($user && method_exists($user, 'isRestricted') && $user->isRestricted() && ! app('impersonate')->isImpersonating()) {
                $message = $user->restrictionMessage();
                Auth::guard($guard)->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect($login)->with('restricted', $message);
            }
        }

        return $next($request);
    }
}
