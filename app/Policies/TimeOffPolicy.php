<?php

namespace App\Policies;

use App\Models\TimeOff;
use App\Models\User;
use App\Policies\Concerns\ChecksBusiness;

/** Configuración del negocio: solo el dueño. */
class TimeOffPolicy
{
    use ChecksBusiness;

    public function viewAny(User $user): bool
    {
        return $this->ownerOnly($user);
    }

    public function view(User $user, TimeOff $model): bool
    {
        return $this->ownerOnly($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->ownerOnly($user, null, write: true);
    }

    public function update(User $user, TimeOff $model): bool
    {
        return $this->ownerOnly($user, $model, write: true);
    }

    public function delete(User $user, TimeOff $model): bool
    {
        return $this->ownerOnly($user, $model, write: true);
    }

    public function deleteAny(User $user): bool
    {
        return $this->ownerOnly($user, null, write: true);
    }
}
