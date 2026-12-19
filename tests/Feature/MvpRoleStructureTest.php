<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Role;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MvpRoleStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_role_enum_defines_canonical_mvp_roles_and_hierarchy(): void
    {
        $this->assertSame(
            ['owner', 'admin', 'manager', 'technician'],
            CompanyRole::values(),
        );

        $this->assertSame('Owner', CompanyRole::Owner->label());
        $this->assertSame('Admin', CompanyRole::Admin->label());
        $this->assertSame('Manager', CompanyRole::Manager->label());
        $this->assertSame('Technician', CompanyRole::Technician->label());

        $this->assertTrue(CompanyRole::Owner->rank() > CompanyRole::Admin->rank());
        $this->assertTrue(CompanyRole::Admin->rank() > CompanyRole::Manager->rank());
        $this->assertTrue(CompanyRole::Manager->rank() > CompanyRole::Technician->rank());

        $this->assertTrue(CompanyRole::Owner->isPrivileged());
        $this->assertTrue(CompanyRole::Admin->isPrivileged());
        $this->assertFalse(CompanyRole::Manager->isPrivileged());
        $this->assertFalse(CompanyRole::Technician->isPrivileged());

        $this->assertTrue(CompanyRole::Owner->isAtLeast(CompanyRole::Admin));
        $this->assertTrue(CompanyRole::Manager->isAtLeast(CompanyRole::Technician));
        $this->assertFalse(CompanyRole::Technician->isAtLeast(CompanyRole::Manager));
    }

    public function test_role_seeder_seeds_mvp_roles_idempotently(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->assertDatabaseCount('roles', 4);

        foreach (CompanyRole::cases() as $enumRole) {
            $role = Role::query()->where('slug', $enumRole->value)->firstOrFail();

            $this->assertSame($enumRole->label(), $role->name);
            $this->assertSame($enumRole, $role->companyRole());
            $this->assertTrue($role->isSystemRole());
        }
    }

    public function test_custom_non_system_role_is_not_marked_as_mvp_system_role(): void
    {
        $customRole = Role::create(['name' => 'Dispatcher', 'slug' => 'dispatcher']);

        $this->assertNull($customRole->companyRole());
        $this->assertFalse($customRole->isSystemRole());
    }
}
