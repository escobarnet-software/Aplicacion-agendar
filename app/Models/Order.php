<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Pedido para pasar a recoger. */
class Order extends Model
{
    use BelongsToBusiness, StoresDatesInUtc;

    protected $attributes = ['status' => 'recibido', 'source' => 'pagina_publica'];

    protected $fillable = [
        'business_id', 'customer_id', 'code', 'public_token', 'pickup_at', 'status', 'total', 'notes', 'source',
        'deposit_amount', 'deposit_status', 'deposit_reference', 'confirmed_at', 'ready_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'pickup_at' => 'immutable_datetime',
            'status' => OrderStatus::class,
            'total' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'ready_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->public_token ??= Str::random(40);
            $order->code ??= static::nextCode($order->business_id);
        });
    }

    /** Código corto para decirlo en el mostrador: P-0042. */
    public static function nextCode(int $businessId): string
    {
        $n = static::withoutGlobalScopes()->where('business_id', $businessId)->count() + 1;

        return 'P-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withoutGlobalScopes();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function localPickup(): CarbonImmutable
    {
        return $this->pickup_at->setTimezone($this->business?->timezone ?? 'America/El_Salvador');
    }

    public function manageUrl(): string
    {
        return route('order.manage', $this->public_token);
    }
}
