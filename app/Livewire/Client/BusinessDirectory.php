<?php

namespace App\Livewire\Client;

use App\Enums\BusinessType;
use App\Models\Business;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Buscar un negocio para reservar. */
#[Layout('layouts.client-app')]
class BusinessDirectory extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'tipo', except: '')]
    public string $type = '';

    public function render()
    {
        $businesses = Business::query()
            ->whereNull('suspended_at')
            ->whereNotNull('onboarded_at')
            ->whereHas('services', fn ($q) => $q->withoutGlobalScopes()->where('is_active', true))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('name', 'ilike', $term)->orWhere('municipality', 'ilike', $term)->orWhere('department', 'ilike', $term));
            })
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->filter(fn (Business $b) => $b->isWritable() && $b->setting('booking_enabled', true))
            ->values();

        return view('livewire.client.directory', [
            'businesses' => $businesses,
            'types' => BusinessType::cases(),
        ])->title('Reservar');
    }
}
