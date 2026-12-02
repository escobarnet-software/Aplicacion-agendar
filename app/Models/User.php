<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\StoresDatesInUtc;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements FilamentUser, HasTenants, MustVerifyEmail
{
    use Concerns\HasRestrictions, HasFactory, Notifiable, StoresDatesInUtc;

    protected $attributes = ['is_active' => true, 'role' => 'owner'];

    protected $fillable = [
        'business_id', 'name', 'email', 'phone', 'role', 'password', 'is_active', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** Ficha de profesional vinculada a este usuario (si es profesional). */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(Staff::class)->withoutGlobalScopes();
    }

    // ---- Roles ----

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isProfessional(): bool
    {
        return $this->role === UserRole::Professional;
    }

    public function isReceptionist(): bool
    {
        return $this->role === UserRole::Receptionist;
    }

    /** Puede gestionar la agenda de todo el negocio. */
    public function managesAllAppointments(): bool
    {
        return $this->isOwner() || $this->isReceptionist();
    }

    // ---- Filament ----

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isRestricted()) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->isSuperAdmin(),
            'app' => $this->business_id !== null,
            default => false,
        };
    }

    public function getTenants(Panel $panel): Collection
    {
        return $this->business ? collect([$this->business]) : collect();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return (int) $this->business_id === (int) $tenant->getKey();
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        return $this->business;
    }

    // ---- Impersonación ----

    public function canImpersonate(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canBeImpersonated(): bool
    {
        return ! $this->isSuperAdmin() && $this->business_id !== null;
    }
}
