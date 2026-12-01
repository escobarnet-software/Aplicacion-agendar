<?php

namespace App\Livewire\Client;

use App\Models\Appointment;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Las citas del cliente en todos los negocios. */
#[Layout('layouts.client-app')]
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

        $orders = Order::withoutGlobalScopes()->with(['business', 'items'])
            ->whereIn('customer_id', $client->customers()->pluck('id'))
            ->orderByDesc('pickup_at')->limit(30)->get();

        return view('livewire.client.my-appointments', [
            'client' => $client,
            'orders' => $orders->filter(fn ($o) => $o->status->isActive())->sortBy('pickup_at'),
            'upcoming' => $all->filter(fn (Appointment $a) => $a->starts_at->isFuture() && $a->status->isActive())->sortBy('starts_at'),
            'past' => $all->reject(fn (Appointment $a) => $a->starts_at->isFuture() && $a->status->isActive())->take(30),
        ])->title('Mis reservas');
    }
}
