<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Model;

class WhatsappAccount extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    public const STATUS_PENDING = 'pendiente';

    public const STATUS_CONNECTED = 'conectado';

    public const STATUS_ERROR = 'error';

    protected $fillable = [
        'business_id', 'waba_id', 'phone_number_id', 'display_phone', 'access_token', 'app_secret',
        'template_language', 'status', 'last_error', 'verified_at',
    ];

    protected $hidden = ['access_token', 'app_secret'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'app_secret' => 'encrypted',
            'verified_at' => 'datetime',
        ];
    }

    public function isConnected(): bool
    {
        return $this->status === self::STATUS_CONNECTED;
    }
}
