<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksBusiness;

/** Equipo del negocio: solo el dueño lo administra. */
class UserPolicy
{
    use ChecksBusiness;

    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, User $model): bool
    {
        return $this->ownerOnly($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->ownerOnly($user, null, write: true);
    }

    public function update(User $user, User $model): bool
    {
        return $this->ownerOnly($user, $model, write: true);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $this->ownerOnly($user, $model, write: true);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
