<?php

namespace App\Rules;

use App\Support\FullName;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidFullName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($problem = FullName::problem(is_string($value) ? $value : null)) {
            $fail($problem);
        }
    }
}
