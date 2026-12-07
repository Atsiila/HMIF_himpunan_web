<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // ---------------- Relations ----------------

    public function roles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function member(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function notificationsLog(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Notification::class)->latest();
    }

    public function activityLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    // ---------------- RBAC ----------------

    public function isSuperAdmin(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->roles
            ->where('code', 'super-admin')
            ->where('is_system', true)
            ->isNotEmpty();
    }

    public function highestRoleLevel(): int
    {
        return (int) ($this->highestRole()?->level ?? 255);
    }

    public function canManageRole(Role $target): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (int) $target->level > $this->highestRoleLevel();
    }

    public function canManageUser(User $target): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $target->highestRoleLevel() > $this->highestRoleLevel();
    }

    public function hasRole(string ...$codes): bool
    {
        return $this->roles->whereIn('code', $codes)->isNotEmpty();
    }

    /**
     * Super Admin menembus semua permission; role lain diuji lewat tabel permission_role.
     */
    public function hasPermission(string $slug): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->permissionSlugs()->contains($slug);
    }

    public function hasAnyPermission(string ...$slugs): bool
    {
        foreach ($slugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    public function permissionSlugs(): Collection
    {
        return cache()
            ->remember('user.permissions.' . $this->getKey(), 300, function () {
                return Permission::query()
                    ->join('permission_role', 'permission_role.permission_id', '=', 'permissions.id')
                    ->join('role_user', 'role_user.role_id', '=', 'permission_role.role_id')
                    ->where('role_user.user_id', $this->getKey())
                    ->distinct()
                    ->pluck('permissions.slug');
            });
    }

    public function highestRole(): ?Role
    {
        return $this->roles->sortBy('level')->first();
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->highestRole()?->name ?? 'Anggota';
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }

        return $this->member?->photo_url ?? asset('images/member-placeholder.svg');
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1));
    }

    public function canAccessFinance(): bool
    {
        return $this->hasPermission('finance.view');
    }

    /**
     * Clear the memoised permission set whenever role assignments change.
     */
    public function forgetPermissionCache(): void
    {
        cache()->forget('user.permissions.' . $this->getKey());
    }
}
