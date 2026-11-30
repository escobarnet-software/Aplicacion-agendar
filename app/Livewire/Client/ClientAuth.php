<?php

namespace App\Livewire\Client;

use App\Actions\RegisterClientAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Entrar o crear la cuenta de cliente (fuera del flujo de reserva). */
#[Layout('layouts.booking')]
class ClientAuth extends Component
{
    #[Url(as: 'modo')]
    public string $mode = 'login';

    public string $name = '';

    public string $dui = '';

    public string $phone = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        if (Auth::guard('client')->check()) {
            $this->redirectRoute('client.appointments', navigate: false);
        }

        $this->mode = request()->routeIs('client.register') ? 'register' : $this->mode;
    }

    public function login(): void
    {
        $key = 'client-login:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('email', 'Demasiados intentos. Espere un minuto.');

            return;
        }

        if (! Auth::guard('client')->attempt(['email' => strtolower(trim($this->email)), 'password' => $this->password, 'is_active' => true], true)) {
            RateLimiter::hit($key, 60);
            $this->addError('email', 'El correo o la contraseña no coinciden.');

            return;
        }

        session()->regenerate();
        $this->redirectRoute('client.appointments');
    }

    public function register(RegisterClientAccount $register): void
    {
        $register->handle($this->only(['name', 'dui', 'phone', 'email', 'password', 'password_confirmation']));
        $this->redirectRoute('client.appointments');
    }

    public function render()
    {
        return view('livewire.client.auth')->title($this->mode === 'register' ? 'Crear mi cuenta' : 'Entrar a mis citas')
            ->layoutData(['business' => null, 'noindex' => true]);
    }
}
