<?php

namespace App\Models;

use App\Enums\SystemPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permission extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function systemPermission(): ?SystemPermission
    {
        return SystemPermission::tryFrom($this->slug);
    }

    public function isSystemPermission(): bool
    {
        return $this->systemPermission() !== null;
    }

    public function moduleLabel(): string
    {
        return $this->systemPermission()?->module() ?? 'Custom';
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions', 'permission_id', 'role_id')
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
