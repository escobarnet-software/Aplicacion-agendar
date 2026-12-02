<?php

namespace App\Livewire\Client;

use App\Rules\ValidFullName;
use App\Support\FullName;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Cuentas antiguas con apodo o nombre incompleto: deben escribir su nombre completo para seguir. */
#[Layout('layouts.client-app')]
class ClientCompleteName extends Component
{
    public string $name = '';

    public function mount(): void
    {
        $client = Auth::guard('client')->user();
        if ($client->hasFullName()) {
            $this->redirectRoute('client.home');

            return;
        }
        $this->name = (string) $client->name;
    }

    public function save(): void
    {
        $this->validate(['name' => ['required', 'string', 'max:120', new ValidFullName]], ['name.required' => 'Escriba su nombre completo.']);

        Auth::guard('client')->user()->forceFill(['name' => FullName::normalize($this->name)])->save();
        $this->redirectIntended(route('client.home'));
    }

    public function render()
    {
        return view('livewire.client.complete-name')->title('Complete su nombre');
    }
}
