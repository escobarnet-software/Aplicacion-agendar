<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use App\Policies\Concerns\ChecksBusiness;

class AppointmentPolicy
{
    use ChecksBusiness;

    public function viewAny(User $user): bool
    {
        return $user->business_id !== null;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        if (! $this->sameBusiness($user, $appointment)) {
            return false;
        }

        // El profesional solo ve su propia agenda.
        return $user->managesAllAppointments()
            || (int) $appointment->staff?->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $this->writable($user)
            && ($user->managesAllAppointments() || $user->staffProfile !== null);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->writable($user) && $this->view($user, $appointment);
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $this->ownerOnly($user, $appointment, write: true);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
