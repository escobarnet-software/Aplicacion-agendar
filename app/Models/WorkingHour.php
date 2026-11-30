<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkingHour extends Model
{
    use BelongsToBusiness, HasFactory, StoresDatesInUtc;

    public const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        0 => 'Domingo',
    ];

    protected $fillable = ['business_id', 'staff_id', 'day_of_week', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (WorkingHour $hour): void {
            if (empty($hour->business_id) && $hour->staff_id) {
                $hour->business_id = Staff::withoutGlobalScopes()->whereKey($hour->staff_id)->value('business_id');
            }
        });
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
