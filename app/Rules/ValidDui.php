<?php

namespace App\Rules;

use App\Support\Dui;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidDui implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Dui::isValid(is_string($value) ? $value : null)) {
            $fail('Escriba un DUI válido de 9 dígitos, por ejemplo 01234567-8.');
        }
    }
}
