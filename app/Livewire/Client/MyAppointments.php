<?php

namespace App\Livewire\Client;

use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Las citas del cliente en todos los negocios. */
#[Layout('layouts.booking')]
class MyAppointments extends Component
{
    public function logout(): void
    {
        Auth::guard('client')->logout();
        session()->regenerateToken();
        $this->redirectRoute('client.login');
    }

    public function render()
    {
        $client = Auth::guard('client')->user();
        $all = $client->appointments()->with(['business', 'service', 'staff'])->orderByDesc('starts_at')->get();

        return view('livewire.client.my-appointments', [
            'client' => $client,
            'upcoming' => $all->filter(fn (Appointment $a) => $a->starts_at->isFuture() && $a->status->isActive())->sortBy('starts_at'),
            'past' => $all->reject(fn (Appointment $a) => $a->starts_at->isFuture() && $a->status->isActive())->take(30),
        ])->title('Mis citas')->layoutData(['business' => null, 'noindex' => true]);
    }
}
