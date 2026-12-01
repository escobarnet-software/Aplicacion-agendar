<?php

namespace App\Livewire\Booking\Concerns;

use App\Actions\LoginClientAccount;
use App\Actions\RegisterClientAccount;
use App\Models\ClientAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;

/** Crear cuenta con DUI o entrar con teléfono/DUI dentro de cualquier flujo de reserva. */
trait ClientAccountForm
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public bool $consent = true;

    /** register | login: formulario de cuenta en el paso de datos */
    public string $authMode = 'register';

    public string $dui = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $loginEmail = '';

    public string $loginPassword = '';

    #[Computed]
    public function client(): ?ClientAccount
    {
        return Auth::guard('client')->user();
    }

    public function registerClient(RegisterClientAccount $register): void
    {
        if (RateLimiter::tooManyAttempts('client-register:'.request()->ip(), 5)) {
            $this->addError('email', 'Demasiados intentos. Espere unos minutos.');

            return;
        }
        RateLimiter::hit('client-register:'.request()->ip(), 600);

        $register->handle([
            'name' => $this->name, 'dui' => $this->dui, 'phone' => $this->phone, 'email' => $this->email,
            'password' => $this->password, 'password_confirmation' => $this->password_confirmation,
        ]);

        $this->reset('password', 'password_confirmation');
        unset($this->client);
    }

    /** Entra con teléfono o DUI ($loginEmail guarda ese dato por compatibilidad). */
    public function loginClient(LoginClientAccount $login): void
    {
        if ($error = $login->handle($this->loginEmail, $this->loginPassword)) {
            $this->addError('loginEmail', $error);
            $this->reset('loginPassword');

            return;
        }

        $this->reset('loginPassword');
        unset($this->client);
    }

    public function logoutClient(): void
    {
        Auth::guard('client')->logout();
        unset($this->client);
    }
}
