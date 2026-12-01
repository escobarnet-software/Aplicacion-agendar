<?php

namespace App\Models;

use App\Enums\BookingMode;
use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use BelongsToBusiness, HasFactory, StoresDatesInUtc;

    protected $attributes = ['is_active' => true, 'buffer_minutes' => 0, 'sort_order' => 0];

    protected $fillable = [
        'business_id', 'name', 'description', 'duration_minutes', 'buffer_minutes', 'price', 'price_unit',
        'deposit_amount', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'is_active' => 'boolean',
            'duration_minutes' => 'integer',
            'buffer_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Hospedaje: el precio es por noche y la duración no aplica (se reserva por fechas).
        static::saving(function (Service $service): void {
            $business = Business::find($service->business_id);

            if ($business?->mode() === BookingMode::Stays) {
                $service->duration_minutes = 1440;
                $service->buffer_minutes = 0;
                $service->price_unit = 'noche';
            }

            $service->duration_minutes ??= 30;
        });
    }

    public function isPerNight(): bool
    {
        return $this->price_unit === 'noche';
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class)
            ->withPivot(['price_override', 'duration_override']);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** Duración efectiva con un profesional (puede tener duración propia). */
    public function durationFor(?Staff $staff): int
    {
        $override = $staff ? $this->pivotFor($staff)?->duration_override : null;

        return (int) ($override ?: $this->duration_minutes);
    }

    public function priceFor(?Staff $staff): string
    {
        $override = $staff ? $this->pivotFor($staff)?->price_override : null;

        return (string) ($override ?? $this->price);
    }

    protected function pivotFor(Staff $staff): ?object
    {
        if ($staff->relationLoaded('pivot') && $staff->pivot?->service_id === $this->id) {
            return $staff->pivot;
        }

        return \DB::table('service_staff')
            ->where('service_id', $this->id)
            ->where('staff_id', $staff->id)
            ->first();
    }

    public function formattedPrice(): string
    {
        return '$'.number_format((float) $this->price, 2);
    }

    public function formattedDuration(): string
    {
        $m = $this->duration_minutes;

        if ($m < 60) {
            return "{$m} min";
        }

        $h = intdiv($m, 60);
        $rest = $m % 60;

        return $rest ? "{$h} h {$rest} min" : "{$h} h";
    }
}
