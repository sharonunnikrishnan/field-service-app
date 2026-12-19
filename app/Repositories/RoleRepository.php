<?php

namespace App\Repositories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RoleRepository
{
    /**
     * Build a query listing roles with permission counts and company-scoped membership counts.
     *
     * @return Builder<Role>
     */
    public function queryForCompanySummary(int $companyId, ?string $search = null): Builder
    {
        return Role::query()
            ->withCount([
                'permissions',
                'memberships as company_memberships_count' => fn (Builder $query) => $query->where('company_id', $companyId),
            ])
            ->when(filled($search), function (Builder $query) use ($search): void {
                $term = '%'.trim((string) $search).'%';
                $query->where(function (Builder $subQuery) use ($term): void {
                    $subQuery->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->orderBy('id');
    }

    /**
     * @return Collection<int, Role>
     */
    public function allOrdered(): Collection
    {
        return Role::query()->orderBy('id')->get();
    }

    public function findOrFail(int $id): Role
    {
        return Role::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Role
    {
        return Role::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Role $role, array $attributes): Role
    {
        $role->update($attributes);

        return $role->refresh();
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }
}
