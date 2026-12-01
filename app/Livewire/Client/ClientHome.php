<?php

namespace App\Livewire\Client;

use App\Models\Appointment;
use App\Models\Business;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Inicio de la app de clientes: la próxima cita y accesos rápidos. */
#[Layout('layouts.client-app')]
class ClientHome extends Component
{
    public function render()
    {
        $client = Auth::guard('client')->user();
        $appointments = $client->appointments()->with(['business', 'service', 'staff'])->get();

        $upcoming = $appointments->filter(fn (Appointment $a) => $a->starts_at->isFuture() && $a->status->isActive())->sortBy('starts_at')->values();

        $recentBusinesses = Business::whereIn('id', $appointments->sortByDesc('starts_at')->pluck('business_id')->unique()->take(6))->get();

        return view('livewire.client.home', [
            'client' => $client,
            'next' => $upcoming->first(),
            'moreCount' => max(0, $upcoming->count() - 1),
            'recentBusinesses' => $recentBusinesses,
        ])->title('Inicio');
    }
}
