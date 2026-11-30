<?php

namespace App\Policies;

use App\Models\Staff;
use App\Models\User;
use App\Policies\Concerns\ChecksBusiness;

/** Configuración del negocio: solo el dueño. */
class StaffPolicy
{
    use ChecksBusiness;

    public function viewAny(User $user): bool
    {
        return $this->ownerOnly($user);
    }

    public function view(User $user, Staff $model): bool
    {
        return $this->ownerOnly($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->ownerOnly($user, null, write: true);
    }

    public function update(User $user, Staff $model): bool
    {
        return $this->ownerOnly($user, $model, write: true);
    }

    public function delete(User $user, Staff $model): bool
    {
        return $this->ownerOnly($user, $model, write: true);
    }

    public function deleteAny(User $user): bool
    {
        return $this->ownerOnly($user, null, write: true);
    }
}
