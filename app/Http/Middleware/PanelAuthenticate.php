<?php

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Igual que el de Filament, pero si la cuenta está restringida o baneada
 * cierra la sesión y lleva al inicio de sesión con el motivo (en vez de un error 403).
 */
class PanelAuthenticate extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();

        if ($user && method_exists($user, 'isRestricted') && $user->isRestricted() && ! app('impersonate')->isImpersonating()) {
            $message = $user->restrictionMessage();
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw new HttpResponseException(redirect(Filament::getLoginUrl())->with('restricted', $message));
        }

        parent::authenticate($request, $guards);
    }
}
