<?php

namespace App\Policies;

use App\Models\ScheduleRequest;
use App\Models\User;
use App\Policies\Concerns\ChecksBusiness;

class ScheduleRequestPolicy
{
    use ChecksBusiness;

    public function viewAny(User $user): bool
    {
        return $this->ownerOnly($user);
    }

    public function view(User $user, ScheduleRequest $request): bool
    {
        return $this->ownerOnly($user, $request);
    }

    public function update(User $user, ScheduleRequest $request): bool
    {
        return $this->ownerOnly($user, $request);
    }
}
