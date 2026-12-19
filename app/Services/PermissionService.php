<?php

namespace App\Services;

use App\Enums\CompanyRole;
use App\Models\Permission;
use App\Models\Role;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PermissionService
{
    public function __construct(
        protected readonly PermissionRepository $permissionRepository,
        protected readonly RoleRepository $roleRepository,
    ) {}

    /**
     * Paginate permissions matching optional search text.
     *
     * @return LengthAwarePaginator<int, Permission>
     */
    public function paginate(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $safePerPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;

        return $this->permissionRepository->query($search)->paginate($safePerPage);
    }

    /**
     * Group all permissions by module label for permission-matrix assignment views.
     *
     * @return array<string, list<Permission>>
     */
    public function allGroupedByModule(): array
    {
        $grouped = [];

        foreach ($this->permissionRepository->allOrdered() as $permission) {
            $grouped[$permission->moduleLabel()][] = $permission;
        }

        return $grouped;
    }

    /**
     * Synchronize the permissions assigned to a role atomically.
     *
     * @param  array<int, int|string>  $permissionIds
     */
    public function syncRolePermissions(int $roleId, array $permissionIds): Role
    {
        $role = $this->roleRepository->findOrFail($roleId);

        if ($role->companyRole() === CompanyRole::Owner) {
            throw new DomainException('Owner role permissions remain full access and cannot be restricted.');
        }

        $normalizedIds = array_values(array_unique(array_map(
            static fn (int|string $id): int => (int) $id,
            $permissionIds,
        )));

        $validIds = $this->permissionRepository->findExistingIds($normalizedIds);

        if (count($validIds) !== count($normalizedIds)) {
            throw new DomainException('One or more selected permissions do not exist.');
        }

        return DB::transaction(function () use ($role, $validIds): Role {
            $role->permissions()->sync($validIds);

            return $role->load('permissions');
        }, attempts: 3);
    }

    /**
     * Create a custom permission record.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Permission
    {
        $name = trim((string) $data['name']);
        $slugInput = isset($data['slug']) && trim((string) $data['slug']) !== ''
            ? strtolower(trim((string) $data['slug']))
            : Str::slug($name, '.');

        if ($slugInput === '') {
            throw new DomainException('A valid permission slug is required.');
        }

        return DB::transaction(fn (): Permission => $this->permissionRepository->create([
            'name' => $name,
            'slug' => $slugInput,
        ]), attempts: 3);
    }

    /**
     * Update a permission while keeping system permission slugs immutable.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Permission
    {
        $permission = $this->permissionRepository->findOrFail($id);
        $payload = ['name' => trim((string) $data['name'])];

        if (isset($data['slug']) && trim((string) $data['slug']) !== '') {
            $normalizedSlug = strtolower(trim((string) $data['slug']));

            if ($permission->isSystemPermission() && $normalizedSlug !== $permission->slug) {
                throw new DomainException('System MVP permission slugs cannot be modified.');
            }

            if (! $permission->isSystemPermission()) {
                $payload['slug'] = $normalizedSlug;
            }
        }

        return DB::transaction(
            fn (): Permission => $this->permissionRepository->update($permission, $payload),
            attempts: 3,
        );
    }

    /**
     * Delete a custom permission only when it is not a system permission or assigned to any role.
     */
    public function delete(int $id): void
    {
        $permission = $this->permissionRepository->findOrFail($id);

        if ($permission->isSystemPermission()) {
            throw new DomainException('System MVP permissions cannot be deleted.');
        }

        if ($permission->roles()->exists()) {
            throw new DomainException('Cannot delete a permission assigned to one or more roles.');
        }

        DB::transaction(function () use ($permission): void {
            $this->permissionRepository->delete($permission);
        }, attempts: 3);
    }
}
