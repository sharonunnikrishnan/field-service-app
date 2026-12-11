<?php

namespace App\Repositories;

use App\Models\Company;

class CompanyRepository
{
    /**
     * Create a new company record.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Company
    {
        return Company::query()->create($attributes);
    }
}
