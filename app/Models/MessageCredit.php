<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mensajes extra comprados por un negocio. Se usan cuando se acaba el cupo del plan. */
class MessageCredit extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    protected $fillable = ['business_id', 'message_pack_id', 'messages', 'remaining', 'price', 'expires_at', 'reference', 'recorded_by'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'expires_at' => 'datetime', 'messages' => 'integer', 'remaining' => 'integer'];
    }

    public function pack(): BelongsTo
    {
        return $this->belongsTo(MessagePack::class, 'message_pack_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('remaining', '>', 0)->where('expires_at', '>', now());
    }
}
