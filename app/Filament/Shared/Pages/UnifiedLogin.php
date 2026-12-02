<?php

namespace App\Filament\Shared\Pages;

use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Un solo inicio de sesión para todos los roles: si alguien entra por la
 * pantalla del otro panel, se le lleva al suyo en vez de rechazar su clave.
 */
class UnifiedLogin extends Login
{
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if (! $user instanceof User || $user->isRestricted()) {
            return false;
        }

        return $user->canAccessPanel(Filament::getPanel('app')) || $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function authenticate(): ?LoginResponse
    {
        // Cuenta restringida o baneada: se dice claramente (con la clave correcta), en vez de «datos incorrectos».
        $data = $this->form->getState();
        $candidate = User::where('email', $data['email'] ?? '')->first();
        if ($candidate && $candidate->isRestricted() && Hash::check($data['password'] ?? '', $candidate->password)) {
            throw ValidationException::withMessages(['data.email' => $candidate->restrictionMessage()]);
        }

        $response = parent::authenticate();
        $user = Filament::auth()->user();

        if ($response && $user instanceof User && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            $this->redirect($user->isSuperAdmin() ? url('/admin') : url('/app'));

            return null;
        }

        return $response;
    }
}
