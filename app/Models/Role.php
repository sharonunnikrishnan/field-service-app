<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function companyRole(): ?CompanyRole
    {
        return CompanyRole::tryFrom($this->slug);
    }

    public function isSystemRole(): bool
    {
        return $this->companyRole() !== null;
    }

    /**
     * Get the list of permission slugs granted to this role.
     *
     * @return list<string>
     */
    public function permissionSlugs(): array
    {
        if ($this->companyRole() === CompanyRole::Owner) {
            return SystemPermission::values();
        }

        if ($this->relationLoaded('permissions')) {
            /** @var list<string> $slugs */
            $slugs = $this->permissions
                ->pluck('slug')
                ->map(static fn (mixed $slug): string => (string) $slug)
                ->values()
                ->all();

            return $slugs;
        }

        /** @var list<string> $slugs */
        $slugs = $this->permissions()
            ->pluck('slug')
            ->map(static fn (mixed $slug): string => (string) $slug)
            ->values()
            ->all();

        return $slugs;
    }

    public function hasPermission(SystemPermission|string $permission): bool
    {
        if ($this->companyRole() === CompanyRole::Owner) {
            return true;
        }

        $slug = $permission instanceof SystemPermission ? $permission->value : $permission;

        return in_array($slug, $this->permissionSlugs(), true);
    }

    /**
     * @return HasMany<CompanyMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions', 'role_id', 'permission_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<RolePermission, $this>
     */
    public function rolePermissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }
}
