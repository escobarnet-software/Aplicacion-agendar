<?php

namespace App\Livewire\Booking;

use Livewire\Component;

class BookingPage extends Component
{
    public string $slug;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function render()
    {
        return view('livewire.booking.placeholder');
    }
}
