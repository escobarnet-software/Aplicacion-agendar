<?php

namespace App\Models;

use App\Models\Concerns\StoresDatesInUtc;
use App\Support\Dui;
use App\Support\FullName;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Cuenta del cliente final (guard "client"). */
class ClientAccount extends Authenticatable
{
    use Concerns\HasRestrictions, Notifiable, StoresDatesInUtc;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'email', 'phone', 'dui', 'dui_hash', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'dui', 'dui_hash'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'dui' => 'encrypted', 'is_active' => 'boolean', 'email_verified_at' => 'datetime', 'phone_verified_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (ClientAccount $account) {
            if ($account->isDirty('dui') && $account->dui) {
                $account->dui_hash = Dui::hash($account->dui);
            }
        });
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class)->withoutGlobalScopes();
    }

    public function appointments()
    {
        return Appointment::withoutGlobalScopes()->whereIn('customer_id', $this->customers()->pluck('id'));
    }

    /** Marca correo y teléfono como confirmados (cuentas creadas por el administrador o en pruebas). */
    public function markVerified(): static
    {
        $this->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();

        return $this;
    }

    /** Confirmó su teléfono con el código. */
    public function isVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }

    /** Tiene nombre y apellido (los apodos sueltos deben completarse). */
    public function hasFullName(): bool
    {
        return FullName::isValid($this->name);
    }

    public function maskedEmail(): string
    {
        if (! $this->email || ! str_contains($this->email, '@')) {
            return '';
        }
        [$user, $domain] = explode('@', $this->email, 2);

        return mb_substr($user, 0, 2).str_repeat('•', max(1, mb_strlen($user) - 2)).'@'.$domain;
    }

    public function maskedDui(): string
    {
        return Dui::mask($this->dui);
    }

    public static function findByDui(string $dui): ?self
    {
        $normalized = Dui::normalize($dui);

        return $normalized ? static::where('dui_hash', Dui::hash($normalized))->first() : null;
    }
}
