<?php

namespace App\Models;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\StoresDatesInUtc;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use BelongsToBusiness, HasFactory, StoresDatesInUtc;

    protected $attributes = ['status' => 'pendiente', 'source' => 'panel'];

    protected $fillable = [
        'business_id', 'customer_id', 'staff_id', 'service_id', 'starts_at', 'ends_at', 'blocked_until',
        'status', 'source', 'price', 'notes', 'public_token', 'confirmed_at', 'confirmed_via', 'attendance_ack_at',
        'cancelled_at', 'cancelled_via', 'cancel_reason', 'reminder_24h_sent_at', 'reminder_2h_sent_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'blocked_until' => 'immutable_datetime',
            'status' => AppointmentStatus::class,
            'source' => AppointmentSource::class,
            'price' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'attendance_ack_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'reminder_24h_sent_at' => 'datetime',
            'reminder_2h_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment): void {
            $appointment->public_token ??= Str::random(40);
            $appointment->blocked_until ??= $appointment->ends_at;
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value]);
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->where('status', '!=', AppointmentStatus::Cancelled->value);
    }

    /** Hora local del negocio. */
    public function localStart(): CarbonImmutable
    {
        return $this->starts_at->setTimezone($this->business->timezone ?? config('app.timezone'));
    }

    public function localEnd(): CarbonImmutable
    {
        return $this->ends_at->setTimezone($this->business->timezone ?? config('app.timezone'));
    }

    public function manageUrl(): string
    {
        return route('appointment.manage', $this->public_token);
    }

    /** ¿El cliente todavía puede cancelar o reprogramar desde su enlace? */
    public function canBeChangedByCustomer(): bool
    {
        if (! $this->status->isActive()) {
            return false;
        }

        $hours = (int) $this->business->setting('cancellation_notice_hours', 4);

        return now()->addHours($hours)->lessThanOrEqualTo($this->starts_at);
    }
}
