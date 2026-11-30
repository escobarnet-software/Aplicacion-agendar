<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SalvadoranPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Phone::isValid(is_string($value) ? $value : null)) {
            $fail('Escriba un número de El Salvador de 8 dígitos, por ejemplo 7000-1234.');
        }
    }
}
