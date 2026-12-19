<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Seed canonical MVP permissions and assign defaults to MVP roles idempotently.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $permissionsBySlug = [];

        foreach (SystemPermission::cases() as $enumPermission) {
            $permissionsBySlug[$enumPermission->value] = Permission::query()->firstOrCreate(
                ['slug' => $enumPermission->value],
                ['name' => $enumPermission->label()],
            );
        }

        /** @var array<string, Role> $roles */
        $roles = Role::query()
            ->whereIn('slug', CompanyRole::values())
            ->get()
            ->keyBy('slug')
            ->all();

        foreach (CompanyRole::cases() as $companyRole) {
            $role = $roles[$companyRole->value] ?? null;

            if (! $role instanceof Role) {
                continue;
            }

            $permissionIds = [];

            foreach (SystemPermission::defaultSlugsFor($companyRole) as $slug) {
                if (isset($permissionsBySlug[$slug])) {
                    $permissionIds[] = $permissionsBySlug[$slug]->id;
                }
            }

            $role->permissions()->sync($permissionIds);
        }
    }
}
