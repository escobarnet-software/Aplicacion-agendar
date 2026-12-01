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
            ->where(fn ($q) => $q->whereHas('services', fn ($s) => $s->withoutGlobalScopes()->where('is_active', true))
                ->orWhereHas('products', fn ($p) => $p->withoutGlobalScopes()->where('is_active', true)))
            // Filtro por categoría (Comida, Hospedaje…) o por un tipo exacto.
            ->when($this->type, fn ($q) => $q->whereIn('type', collect(BusinessType::cases())
                ->filter(fn (BusinessType $t) => $t->category() === $this->type || $t->value === $this->type)
                ->map(fn (BusinessType $t) => $t->value)->all()))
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
            'types' => collect(BusinessType::cases())->map->category()->unique()->values()->all(),
        ])->title('Reservar');
    }
}
