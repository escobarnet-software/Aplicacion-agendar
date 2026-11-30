<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Policies\Concerns\ChecksBusiness;

class CustomerPolicy
{
    use ChecksBusiness;

    public function viewAny(User $user): bool
    {
        return $user->business_id !== null && $user->managesAllAppointments();
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->sameBusiness($user, $customer) && $user->managesAllAppointments();
    }

    public function create(User $user): bool
    {
        return $this->writable($user) && $user->managesAllAppointments();
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->writable($user) && $this->view($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->ownerOnly($user, $customer, write: true);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
