<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'employee_id', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<MsEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'employee_id');
    }

    public function primaryRole(): ?RoleName
    {
        $roleName = $this->roles->first()?->name;

        return $roleName !== null ? RoleName::tryFrom($roleName) : null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleName::Admin->value);
    }

    public function isFinance(): bool
    {
        return $this->hasRole(RoleName::Finance->value);
    }

    public function isEmployee(): bool
    {
        return $this->hasRole(RoleName::Employee->value);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'dashboard' || ! $this->active) {
            return false;
        }

        $role = $this->primaryRole();

        if ($role === null) {
            return false;
        }

        if ($role === RoleName::Employee) {
            return $this->employee_id !== null && $this->employee()->exists();
        }

        return true;
    }
}
