<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Staff extends Model
{
    use BelongsToBusiness, HasFactory, StoresDatesInUtc;

    protected $table = 'staff';

    protected $attributes = ['is_active' => true, 'color' => '#2563EB', 'sort_order' => 0, 'schedule_mode' => 'fijo'];

    public const MODE_FIXED = 'fijo';

    public const MODE_CUSTOM = 'personalizado';

    protected $fillable = [
        'business_id', 'user_id', 'name', 'specialty', 'capacity', 'color', 'photo_path', 'is_active', 'schedule_mode', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)
            ->withPivot(['price_override', 'duration_override']);
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->orderBy('day_of_week')->orderBy('starts_at');
    }

    public function timeOff(): HasMany
    {
        return $this->hasMany(TimeOff::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function usesBusinessHours(): bool
    {
        return $this->schedule_mode !== self::MODE_CUSTOM;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
