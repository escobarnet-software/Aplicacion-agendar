<?php

namespace App\Models;

use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use StoresDatesInUtc;

    public const UPDATED_AT = null;

    protected $fillable = [
        'business_id', 'user_id', 'impersonator_id', 'action', 'subject_type', 'subject_id', 'meta', 'ip',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
