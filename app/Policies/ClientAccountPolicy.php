<?php

namespace App\Policies;

use App\Models\User;

/** Solo el súper administrador (Gate::before). */
class ClientAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }
}
