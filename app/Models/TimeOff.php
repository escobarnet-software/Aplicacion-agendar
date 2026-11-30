<?php

namespace App\Models;

use App\Enums\TimeOffReason;
use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeOff extends Model
{
    use BelongsToBusiness, HasFactory, StoresDatesInUtc;

    protected $table = 'time_off';

    protected $fillable = ['business_id', 'staff_id', 'starts_at', 'ends_at', 'reason', 'note'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reason' => TimeOffReason::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TimeOff $off): void {
            if (empty($off->business_id) && $off->staff_id) {
                $off->business_id = Staff::withoutGlobalScopes()->whereKey($off->staff_id)->value('business_id');
            }
        });
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
