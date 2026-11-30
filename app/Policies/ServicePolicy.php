<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use App\Policies\Concerns\ChecksBusiness;

/** Configuración del negocio: solo el dueño. */
class ServicePolicy
{
    use ChecksBusiness;

    public function viewAny(User $user): bool
    {
        return $this->ownerOnly($user);
    }

    public function view(User $user, Service $model): bool
    {
        return $this->ownerOnly($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->ownerOnly($user, null, write: true);
    }

    public function update(User $user, Service $model): bool
    {
        return $this->ownerOnly($user, $model, write: true);
    }

    public function delete(User $user, Service $model): bool
    {
        return $this->ownerOnly($user, $model, write: true);
    }

    public function deleteAny(User $user): bool
    {
        return $this->ownerOnly($user, null, write: true);
    }
}
