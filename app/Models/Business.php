<?php

namespace App\Models;

use App\Enums\BookingMode;
use App\Enums\BusinessType;
use App\Enums\SubscriptionState;
use App\Models\Concerns\StoresDatesInUtc;
use App\Services\SubscriptionService;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Business extends Model implements HasAvatar, HasName
{
    use HasFactory, StoresDatesInUtc;

    public const DEFAULT_SETTINGS = [
        'slot_interval' => 15,
        'min_notice_minutes' => 120,
        'max_days_ahead' => 60,
        'cancellation_notice_hours' => 4,
        'reminder_2h_enabled' => true,
        'booking_enabled' => true,
        'booking_message' => null,
        'max_active_per_client' => 3,
        'no_show_limit' => 3,
        // Mesas
        'max_party_size' => 10,
        'join_tables' => true,
        // Hospedaje
        'checkin_time' => '15:00',
        'checkout_time' => '12:00',
        'max_nights' => 14,
        // Pedidos para recoger
        'orders_enabled' => false,
        'orders_open' => '10:00',
        'orders_close' => '20:00',
        'orders_days' => [0, 1, 2, 3, 4, 5, 6],
        'orders_prep_minutes' => 30,
        'orders_per_slot' => 5,
        // Anticipos (el cliente paga con el enlace o cuenta del propio negocio)
        'deposit_required' => false,
        'deposit_percent' => 0,
        'deposit_link' => null,
        'deposit_instructions' => null,
    ];

    protected $attributes = ['brand_color' => '#1D4ED8', 'timezone' => 'America/El_Salvador', 'extra_staff' => 0];

    protected $fillable = [
        'name', 'slug', 'type', 'logo_path', 'brand_color', 'phone', 'email', 'address',
        'municipality', 'department', 'timezone', 'plan_id', 'extra_staff', 'trial_ends_at',
        'current_period_ends_at', 'suspended_at', 'suspension_reason', 'onboarded_at', 'settings', 'deposits_enabled',
    ];

    protected function casts(): array
    {
        return [
            'type' => BusinessType::class,
            'settings' => 'array',
            'trial_ends_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'suspended_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'deposits_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Business $business): void {
            if (blank($business->slug)) {
                $business->slug = static::uniqueSlug($business->name);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'negocio';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists() || in_array($slug, static::reservedSlugs(), true)) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    public static function reservedSlugs(): array
    {
        return ['admin', 'app', 'api', 'login', 'registro', 'webhooks', 'r', 'c', 'nuevo'];
    }

    // ---- Relaciones ----

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', 'owner')->oldestOfMany();
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function timeOff(): HasMany
    {
        return $this->hasMany(TimeOff::class);
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class);
    }

    public function whatsappAccount(): HasOne
    {
        return $this->hasOne(WhatsappAccount::class);
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class);
    }

    public function scheduleRequests(): HasMany
    {
        return $this->hasMany(ScheduleRequest::class);
    }

    public function messageCredits(): HasMany
    {
        return $this->hasMany(MessageCredit::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    // ---- Configuración ----

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, static::DEFAULT_SETTINGS[$key] ?? $default);
    }

    public function allSettings(): array
    {
        return array_merge(static::DEFAULT_SETTINGS, $this->settings ?? []);
    }

    // ---- Rubro ----

    /** Cómo reserva este negocio (lo define su tipo). */
    public function mode(): BookingMode
    {
        return ($this->type ?? BusinessType::Other)->mode();
    }

    /** Recibe pedidos para recoger: es su modo principal o lo activó (restaurantes, cafeterías). */
    public function acceptsOrders(): bool
    {
        if ($this->mode() === BookingMode::Orders) {
            return true;
        }

        return (bool) $this->setting('orders_enabled') && $this->planAllowsOrders();
    }

    public function planAllowsOrders(): bool
    {
        return $this->mode() === BookingMode::Orders || (bool) ($this->plan?->allows_orders);
    }

    /** Puede cobrar anticipo: su plan lo incluye o el administrador lo habilitó. */
    public function canTakeDeposits(): bool
    {
        return $this->deposits_enabled || (bool) ($this->plan?->allows_deposits);
    }

    /** Anticipo que debe pagar el cliente para un precio dado (0 si no aplica). */
    public function depositFor(float $price, ?float $fixed = null): float
    {
        if (! $this->canTakeDeposits() || ! $this->setting('deposit_required')) {
            return 0.0;
        }

        if ($fixed !== null && $fixed > 0) {
            return round(min($fixed, $price > 0 ? $price : $fixed), 2);
        }

        return round($price * ((int) $this->setting('deposit_percent', 0)) / 100, 2);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // ---- Suscripción ----

    public function subscriptionState(): SubscriptionState
    {
        return app(SubscriptionService::class)->state($this);
    }

    public function isWritable(): bool
    {
        return $this->subscriptionState()->isWritable();
    }

    public function hasWhatsapp(): bool
    {
        return $this->whatsappAccount?->isConnected() ?? false;
    }

    // ---- Presentación ----

    public function publicUrl(): string
    {
        return route('booking.show', $this->slug);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->logoUrl();
    }

    public function initials(): string
    {
        return Str::of($this->name)->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');
    }
}
