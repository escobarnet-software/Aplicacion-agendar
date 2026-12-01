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
            $digits = preg_replace('/\D/', '', (string) $value);
            $fail(strlen($digits) === 9
                ? 'Ese DUI no es válido: revise el número, sobre todo el último dígito (el que va después del guion).'
                : 'El DUI tiene 9 dígitos, por ejemplo 01234567-8. Lleva '.strlen($digits).'.');
        }
    }
}
