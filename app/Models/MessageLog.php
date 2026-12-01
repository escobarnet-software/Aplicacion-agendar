<?php

namespace App\Models;

use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageLog extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    protected $fillable = [
        'business_id', 'appointment_id', 'order_id', 'customer_id', 'channel', 'direction', 'template', 'to',
        'status', 'provider_message_id', 'estimated_cost', 'charged_to', 'attempts', 'response', 'error',
    ];

    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'template' => MessageTemplate::class,
            'estimated_cost' => 'decimal:4',
            'attempts' => 'integer',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
