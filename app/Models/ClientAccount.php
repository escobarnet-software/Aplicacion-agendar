<?php

namespace App\Models;

use App\Models\Concerns\StoresDatesInUtc;
use App\Support\Dui;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Cuenta del cliente final (guard "client"). */
class ClientAccount extends Authenticatable
{
    use Notifiable, StoresDatesInUtc;

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'email', 'phone', 'dui', 'dui_hash', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'dui', 'dui_hash'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'dui' => 'encrypted', 'is_active' => 'boolean'];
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
