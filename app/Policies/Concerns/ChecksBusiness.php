<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksBusiness
{
    protected function sameBusiness(User $user, Model $model): bool
    {
        return $user->business_id !== null && (int) $user->business_id === (int) $model->business_id;
    }

    protected function writable(User $user): bool
    {
        return (bool) $user->business?->isWritable();
    }

    protected function ownerOnly(User $user, ?Model $model = null, bool $write = false): bool
    {
        if (! $user->isOwner()) {
            return false;
        }

        if ($model && ! $this->sameBusiness($user, $model)) {
            return false;
        }

        return ! $write || $this->writable($user);
    }
}
