<?php

namespace App\Actions;

use App\Models\ClientAccount;
use App\Rules\SalvadoranPhone;
use App\Rules\ValidDui;
use App\Support\Dui;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Crea la cuenta de un cliente final con su DUI y la deja con sesión iniciada. */
class RegisterClientAccount
{
    public function handle(array $data): ClientAccount
    {
        $data['dui_normalized'] = Dui::normalize($data['dui'] ?? null);

        Validator::make($data, [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'dui' => ['required', new ValidDui],
            'dui_normalized' => ['nullable', function ($attr, $value, $fail) {
                if ($value && ClientAccount::where('dui_hash', Dui::hash($value))->exists()) {
                    $fail('Ya existe una cuenta con ese DUI. Inicie sesión.');
                }
            }],
            'phone' => ['required', new SalvadoranPhone],
            'email' => ['required', 'email', 'max:255', 'unique:client_accounts,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Escriba su nombre completo como aparece en su DUI.',
            'name.min' => 'Escriba su nombre completo como aparece en su DUI.',
            'email.required' => 'Escriba su correo; lo usará para entrar.',
            'email.email' => 'Escriba un correo válido, con @.',
            'email.unique' => 'Ya existe una cuenta con ese correo. Inicie sesión.',
            'password.required' => 'Cree una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ], [
            'password' => 'contraseña',
        ])->validate();

        $account = ClientAccount::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => Phone::normalize($data['phone']),
            'dui' => $data['dui_normalized'],
            'password' => $data['password'],
        ]);

        Auth::guard('client')->login($account, true);
        session()->regenerate();

        return $account;
    }
}
