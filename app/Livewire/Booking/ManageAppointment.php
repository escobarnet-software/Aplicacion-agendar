<?php

namespace App\Livewire\Booking;

use Livewire\Component;

class ManageAppointment extends Component
{
    public string $token;

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    public function render()
    {
        return view('livewire.booking.placeholder');
    }
}
