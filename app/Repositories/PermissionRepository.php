<?php

namespace App\Repositories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PermissionRepository
{
    /**
     * @return Builder<Permission>
     */
    public function query(?string $search = null): Builder
    {
        return Permission::query()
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
     * @return Collection<int, Permission>
     */
    public function allOrdered(): Collection
    {
        return Permission::query()->orderBy('id')->get();
    }

    public function findOrFail(int $id): Permission
    {
        return Permission::query()->findOrFail($id);
    }

    /**
     * Filter the provided permission IDs to those actually present in the database.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function findExistingIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var list<int> $existing */
        $existing = Permission::query()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return $existing;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Permission
    {
        return Permission::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Permission $permission, array $attributes): Permission
    {
        $permission->update($attributes);

        return $permission->refresh();
    }

    public function delete(Permission $permission): void
    {
        $permission->delete();
    }
}
