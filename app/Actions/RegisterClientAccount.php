<?php

namespace App\Actions;

use App\Models\ClientAccount;
use App\Rules\SalvadoranPhone;
use App\Rules\ValidFullName;
use App\Services\ClientVerification;
use App\Support\FullName;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crea la cuenta del cliente (nombre completo, WhatsApp, correo y contraseña),
 * inicia su sesión y le manda el código al teléfono para activarla.
 */
class RegisterClientAccount
{
    public function handle(array $data): ClientAccount
    {
        $data['email'] = strtolower(trim((string) ($data['email'] ?? '')));

        Validator::make($data, [
            'name' => ['required', 'string', 'max:120', new ValidFullName],
            'phone' => ['required', new SalvadoranPhone, function ($attr, $value, $fail) {
                if (($p = Phone::normalize($value)) && ClientAccount::where('phone', $p)->exists()) {
                    $fail('Ya existe una cuenta con ese teléfono. Entre con su correo y contraseña.');
                }
            }],
            'email' => ['required', 'email', 'max:255', 'unique:client_accounts,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Escriba su nombre completo (nombre y apellido).',
            'email.required' => 'Escriba su correo: con él entra a su cuenta y le llegan sus comprobantes.',
            'email.email' => 'Escriba un correo válido, con @.',
            'email.unique' => 'Ya existe una cuenta con ese correo. Entre con su correo y contraseña.',
            'password.required' => 'Cree una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ], [
            'password' => 'contraseña',
        ])->validate();

        $account = ClientAccount::create([
            'name' => FullName::normalize($data['name']),
            'email' => $data['email'],
            'phone' => Phone::normalize($data['phone']),
            'password' => $data['password'],
        ]);

        // El correo no necesita código: lo que se verifica es el teléfono.
        $account->forceFill(['email_verified_at' => now()])->save();

        Auth::guard('client')->login($account, true);
        session()->regenerate();

        $codes = app(ClientVerification::class)->send($account);
        if (is_array($codes) && ClientVerification::showCodesOnScreen()) {
            session(['demo_codes' => $codes]);
        }

        return $account;
    }
}
