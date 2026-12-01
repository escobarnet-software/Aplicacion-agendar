<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToBusiness, HasFactory, StoresDatesInUtc;

    protected $attributes = ['no_show_count' => 0];

    protected $fillable = [
        'business_id', 'client_account_id', 'name', 'phone', 'email', 'notes', 'whatsapp_consent_at', 'no_show_count', 'blocked_at', 'block_reason',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_consent_at' => 'datetime',
            'blocked_at' => 'datetime',
            'no_show_count' => 'integer',
        ];
    }

    public function clientAccount(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function hasWhatsappConsent(): bool
    {
        return $this->whatsapp_consent_at !== null;
    }

    /** +50370001234 → 7000-1234 */
    public function formattedPhone(): string
    {
        return Phone::display($this->phone);
    }
}
