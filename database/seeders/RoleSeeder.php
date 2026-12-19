<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the standard MVP roles idempotently.
     */
    public function run(): void
    {
        foreach (CompanyRole::cases() as $role) {
            Role::query()->firstOrCreate(
                ['slug' => $role->value],
                ['name' => $role->label()],
            );
        }
    }
}
