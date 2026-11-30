<?php

namespace App\Models;

use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;

/** Paquete de mensajes extra que Escobar Net vende (editable en /admin). */
class MessagePack extends Model
{
    use StoresDatesInUtc;

    protected $attributes = ['is_active' => true, 'valid_days' => 90, 'sort_order' => 0];

    protected $fillable = ['name', 'messages', 'price', 'valid_days', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean', 'messages' => 'integer', 'valid_days' => 'integer'];
    }

    public function pricePerMessage(): float
    {
        return $this->messages > 0 ? (float) $this->price / $this->messages : 0;
    }
}
