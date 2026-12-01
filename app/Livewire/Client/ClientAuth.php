<?php

namespace App\Livewire\Client;

use App\Actions\LoginClientAccount;
use App\Actions\RegisterClientAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Entrar o crear la cuenta de cliente (fuera del flujo de reserva). */
#[Layout('layouts.client-app')]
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
            $this->redirectRoute('client.home');
        }

        $this->mode = request()->routeIs('client.register') ? 'register' : $this->mode;
    }

    /** Teléfono o DUI para entrar. */
    public string $identifier = '';

    public function login(LoginClientAccount $login): void
    {
        $this->validate(['identifier' => 'required', 'password' => 'required'], [
            'identifier.required' => 'Escriba su teléfono o su DUI.',
            'password.required' => 'Escriba su contraseña.',
        ]);

        if ($error = $login->handle($this->identifier, $this->password)) {
            $this->addError('identifier', $error);
            $this->reset('password');

            return;
        }

        $this->redirectIntended(route('client.home'));
    }

    public function register(RegisterClientAccount $register): void
    {
        $register->handle($this->only(['name', 'dui', 'phone', 'email', 'password', 'password_confirmation']));
        $this->redirectIntended(route('client.home'));
    }

    public function render()
    {
        return view('livewire.client.auth')->title($this->mode === 'register' ? 'Crear mi cuenta' : 'Entrar');
    }
}
