<?php

namespace App\Http\Controllers;

use App\Models\ClientAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Guía de la demostración y acceso de un toque a las cuentas de prueba.
 * Solo funciona con SAAS_DEMO=true; en producción responde 404.
 */
class DemoController extends Controller
{
    public const ACCOUNTS = [
        'cliente' => ['client', 'cliente@correo.test', '/mi'],
        'duena' => ['web', 'duena@sonrisaplena.test', '/app'],
        'recepcion' => ['web', 'recepcion@sonrisaplena.test', '/app'],
        'doctor' => ['web', 'jhernandez@sonrisaplena.test', '/app'],
        'barberia' => ['web', 'kevin@elcortefino.test', '/app'],
        'restaurante' => ['web', 'gabriela@laterraza.test', '/app'],
        'hostal' => ['web', 'roberto@brisasdelmar.test', '/app'],
        'canchas' => ['web', 'mario@elgolazo.test', '/app'],
        'pupuseria' => ['web', 'marta@laesquina.test', '/app'],
        'admin' => ['web', 'admin@escobarnet.test', '/admin'],
    ];

    public function show(): View
    {
        return view('demo.index', ['demo' => config('saas.demo')]);
    }

    public function login(string $role): RedirectResponse
    {
        abort_unless(config('saas.demo') && isset(self::ACCOUNTS[$role]), 404);

        [$guard, $email, $to] = self::ACCOUNTS[$role];

        // Una sola sesión a la vez para que los paneles no se confundan.
        Auth::guard('web')->logout();
        Auth::guard('client')->logout();
        session()->invalidate();
        session()->regenerateToken();

        $user = $guard === 'client'
            ? ClientAccount::where('email', $email)->first()
            : User::where('email', $email)->first();

        abort_unless($user, 404, 'La cuenta de prueba no existe todavía.');

        Auth::guard($guard)->login($user);
        session()->regenerate();

        return redirect($to);
    }
}
