<?php

namespace App\Repositories;

use App\Models\Company;

class CompanyRepository
{
    /**
     * Find a company by ID or return null.
     */
    public function find(int $id): ?Company
    {
        return Company::query()->find($id);
    }

    /**
     * Find a company by ID or throw ModelNotFoundException.
     */
    public function findOrFail(int $id): Company
    {
        return Company::query()->findOrFail($id);
    }

    /**
     * Create a new company record.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Company
    {
        return Company::query()->create($attributes);
    }

    /**
     * Update an existing company record and return fresh state.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Company $company, array $attributes): Company
    {
        $company->update($attributes);

        return $company->refresh();
    }
}
