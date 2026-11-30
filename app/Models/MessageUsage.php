<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;

class MessageUsage extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    protected $table = 'message_usage';

    protected $fillable = ['business_id', 'period', 'sent', 'warned_80_at', 'warned_100_at'];

    protected function casts(): array
    {
        return [
            'sent' => 'integer',
            'warned_80_at' => 'datetime',
            'warned_100_at' => 'datetime',
        ];
    }
}
