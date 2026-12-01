<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;

/** Producto del menú para pedidos para recoger. */
class Product extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    protected $attributes = ['is_active' => true, 'sort_order' => 0];

    protected $fillable = ['business_id', 'name', 'description', 'category', 'price', 'photo_path', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
