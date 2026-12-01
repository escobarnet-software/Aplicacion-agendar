<?php

namespace App\Livewire\Client;

use App\Livewire\Booking\Concerns\ClientAccountForm;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Activar la cuenta con el código del correo y el del WhatsApp. */
#[Layout('layouts.client-app')]
class ClientVerify extends Component
{
    use ClientAccountForm;

    public function mount(): void
    {
        if (Auth::guard('client')->user()?->isVerified()) {
            $this->redirectRoute('client.home');
        }
    }

    public function verifyCodes(): void
    {
        $this->verifyCodesBase();

        if (Auth::guard('client')->user()?->fresh()->isVerified()) {
            $this->redirectIntended(route('client.home'));
        }
    }

    public function logoutClient(): void
    {
        Auth::guard('client')->logout();
        session()->forget('demo_codes');
        $this->redirectRoute('client.register');
    }

    public function render()
    {
        return view('livewire.client.verify')->title('Active su cuenta');
    }
}
