<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property int|null $unit_id
 * @property UserRole|null $role
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property bool $is_active
 * @property Carbon|null $deactivated_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'admin' || ! $this->isActive() || $this->role === null) {
            return false;
        }

    if (in_array($this->role, [UserRole::AdminKomisariat, UserRole::Pengurus], true)) {
        return $this->unit_id !== null;
    }

        return true;
    }

    public function isActive(): bool
    {
        return $this->is_active && $this->deactivated_at === null;
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return $this->isActive()
            && $this->role !== null
            && in_array($this->role, $roles, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin);
    }

    public function isAdminCabang(): bool
    {
        return $this->hasRole(UserRole::AdminCabang);
    }

    public function isPemantau(): bool
    {
        return $this->hasRole(UserRole::Pemantau);
    }

    public function isAdminKomisariat(): bool
    {
        return $this->hasRole(UserRole::AdminKomisariat);
    }

    public function isPengurus(): bool
    {
        return $this->hasRole(UserRole::Pengurus);
    }
    public function hasCabangScope(): bool
    {
        return $this->isActive()
            && $this->role !== null
            && $this->role->isCabangScope();
    }

    public function belongsToUnit(int $unitId): bool
    {
        return $this->isActive()
            && $this->unit_id !== null
            && $this->unit_id === $unitId;
    }

    public function canViewUnit(int $unitId): bool
    {
        return $this->hasCabangScope()
            || (in_array($this->role, [UserRole::AdminKomisariat, UserRole::Pengurus], true) && $this->belongsToUnit($unitId));
    }

    public function canManageUnit(int $unitId): bool
    {
        return $this->hasRole(UserRole::SuperAdmin, UserRole::AdminCabang)
            || ($this->isAdminKomisariat() && $this->belongsToUnit($unitId));
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
