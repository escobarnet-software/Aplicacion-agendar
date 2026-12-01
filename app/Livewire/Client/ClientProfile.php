<?php

namespace App\Livewire\Client;

use App\Models\ClientAccount;
use App\Rules\SalvadoranPhone;
use App\Services\ClientVerification;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Perfil del cliente: sus datos y su contraseña. El DUI no se cambia desde la app. */
#[Layout('layouts.client-app')]
class ClientProfile extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $saved = null;

    public function mount(): void
    {
        $c = Auth::guard('client')->user();
        $this->name = $c->name;
        $this->phone = Phone::display($c->phone);
        $this->email = (string) $c->email;
    }

    public function save(): void
    {
        $c = Auth::guard('client')->user();

        $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', new SalvadoranPhone, function ($a, $v, $fail) use ($c) {
                if (($p = Phone::normalize($v)) && ClientAccount::where('phone', $p)->whereKeyNot($c->id)->exists()) {
                    $fail('Ese teléfono ya lo usa otra cuenta.');
                }
            }],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_accounts', 'email')->ignore($c->id)],
        ], ['email.unique' => 'Ese correo ya lo usa otra cuenta.', 'email.required' => 'El correo es obligatorio: ahí le llegan sus comprobantes.']);

        $email = strtolower(trim($this->email));
        $phone = Phone::normalize($this->phone);
        $changed = [];
        if ($email !== $c->email) {
            $changed['email_verified_at'] = null;
        }
        if ($phone !== $c->phone) {
            $changed['phone_verified_at'] = null;
        }

        $c->forceFill(['name' => trim($this->name), 'phone' => $phone, 'email' => $email] + $changed)->save();

        // Correo o teléfono nuevos: hay que confirmarlos con un código antes de seguir.
        if ($changed !== []) {
            $codes = app(ClientVerification::class)->send($c->fresh());
            if (is_array($codes) && ClientVerification::showCodesOnScreen()) {
                session(['demo_codes' => $codes]);
            }
            $this->redirectRoute('client.verify');

            return;
        }

        $this->saved = 'Sus datos quedaron guardados.';
    }

    public function changePassword(): void
    {
        $c = Auth::guard('client')->user();

        $this->validate([
            'current_password' => ['required', fn ($a, $v, $fail) => Hash::check($v, $c->password) ?: $fail('La contraseña actual no es correcta.')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['password.confirmed' => 'Las contraseñas nuevas no coinciden.'], ['password' => 'contraseña nueva']);

        $c->update(['password' => $this->password]);
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->saved = 'Su contraseña quedó cambiada.';
    }

    public function logout(): void
    {
        Auth::guard('client')->logout();
        session()->regenerateToken();
        $this->redirectRoute('client.login');
    }

    public function render()
    {
        return view('livewire.client.profile', ['client' => Auth::guard('client')->user()])->title('Perfil');
    }
}
