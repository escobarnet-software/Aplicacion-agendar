<?php

namespace App\Models;

use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory, StoresDatesInUtc;

    protected $attributes = ['is_active' => true, 'is_featured' => false];

    protected $fillable = [
        'name', 'slug', 'description', 'monthly_price', 'max_staff', 'extra_staff_price', 'max_messages_per_month',
        'features', 'is_active', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'extra_staff_price' => 'decimal:2',
            'features' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }

    public function formattedPrice(): string
    {
        $price = (float) $this->monthly_price;

        return '$'.(fmod($price, 1.0) === 0.0 ? number_format($price, 0) : number_format($price, 2));
    }
}
