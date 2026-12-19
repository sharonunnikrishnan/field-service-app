<?php

namespace App\Services;

use App\Models\Role;
use App\Repositories\RoleRepository;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleService
{
    public function __construct(
        protected readonly RoleRepository $roleRepository,
    ) {}

    /**
     * Paginate roles with company-scoped membership counts.
     *
     * @return LengthAwarePaginator<int, Role>
     */
    public function paginate(int $companyId, ?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $safePerPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        return $this->roleRepository
            ->queryForCompanySummary($companyId, $search)
            ->paginate($safePerPage);
    }

    public function findOrFail(int $id): Role
    {
        return $this->roleRepository->findOrFail($id);
    }

    /**
     * Create a new custom role.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Role
    {
        $name = trim((string) $data['name']);
        $slugSource = isset($data['slug']) && trim((string) $data['slug']) !== ''
            ? (string) $data['slug']
            : $name;

        $slug = Str::slug($slugSource, '_');

        if ($slug === '') {
            throw new DomainException('A valid role slug is required.');
        }

        return DB::transaction(fn (): Role => $this->roleRepository->create([
            'name' => $name,
            'slug' => $slug,
        ]), attempts: 3);
    }

    /**
     * Update an existing role while preserving system MVP role slug immutability.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Role
    {
        $role = $this->roleRepository->findOrFail($id);
        $name = trim((string) $data['name']);

        $payload = ['name' => $name];

        if (isset($data['slug']) && trim((string) $data['slug']) !== '') {
            $normalizedSlug = Str::slug((string) $data['slug'], '_');

            if ($role->isSystemRole() && $normalizedSlug !== $role->slug) {
                throw new DomainException('System MVP role slugs cannot be modified.');
            }

            if (! $role->isSystemRole()) {
                $payload['slug'] = $normalizedSlug;
            }
        }

        return DB::transaction(
            fn (): Role => $this->roleRepository->update($role, $payload),
            attempts: 3,
        );
    }

    /**
     * Delete a custom role only when it is not a system role or assigned to any membership.
     */
    public function delete(int $id): void
    {
        $role = $this->roleRepository->findOrFail($id);

        if ($role->isSystemRole()) {
            throw new DomainException('System MVP roles cannot be deleted.');
        }

        if ($role->memberships()->exists()) {
            throw new DomainException('Cannot delete a role assigned to existing company memberships.');
        }

        DB::transaction(function () use ($role): void {
            $this->roleRepository->delete($role);
        }, attempts: 3);
    }
}
