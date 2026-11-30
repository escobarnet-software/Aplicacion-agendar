<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use App\Services\ScheduleService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Horario que propone un profesional; el dueño lo aprueba o lo rechaza. */
class ScheduleRequest extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    public const PENDING = 'pendiente';

    public const APPROVED = 'aprobado';

    public const REJECTED = 'rechazado';

    protected $attributes = ['status' => self::PENDING];

    protected $fillable = ['business_id', 'staff_id', 'requested_by', 'blocks', 'message', 'status', 'response', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'reviewed_at' => 'datetime'];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** "Lun 8:00–12:00, 14:00–18:00 · Sáb 8:00–12:00" */
    public function summary(): string
    {
        return ScheduleService::describe($this->blocks ?? []);
    }
}
