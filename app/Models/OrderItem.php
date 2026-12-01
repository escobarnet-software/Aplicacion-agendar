<?php

namespace App\Models;

use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use StoresDatesInUtc;

    protected $fillable = ['order_id', 'product_id', 'name', 'unit_price', 'quantity', 'notes'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'quantity' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subtotal(): float
    {
        return (float) $this->unit_price * $this->quantity;
    }
}
