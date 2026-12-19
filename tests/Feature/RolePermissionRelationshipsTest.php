<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_permission_many_to_many_relationships_sync_and_invert_cleanly(): void
    {
        $owner = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $technician = Role::create(['name' => 'Technician', 'slug' => 'technician']);

        $manageRoles = Permission::create(['name' => 'Manage Roles', 'slug' => 'roles.manage']);
        $viewWorkOrders = Permission::create(['name' => 'View Work Orders', 'slug' => 'work_orders.view']);

        $owner->permissions()->sync([$manageRoles->id, $viewWorkOrders->id]);
        $technician->permissions()->sync([$viewWorkOrders->id]);

        $this->assertSame(
            ['roles.manage', 'work_orders.view'],
            $owner->permissions()->orderBy('slug')->pluck('slug')->all(),
        );
        $this->assertSame(
            ['work_orders.view'],
            $technician->permissions()->pluck('slug')->all(),
        );
        $this->assertSame(
            ['owner', 'technician'],
            $viewWorkOrders->roles()->orderBy('slug')->pluck('slug')->all(),
        );
        $this->assertSame(
            ['owner'],
            $manageRoles->roles()->pluck('slug')->all(),
        );
    }

    public function test_role_permission_pivot_model_links_back_to_role_and_permission(): void
    {
        $role = Role::create(['name' => 'Manager', 'slug' => 'manager']);
        $permission = Permission::create(['name' => 'View Customers', 'slug' => 'customers.view']);

        $pivot = RolePermission::create([
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);

        $this->assertTrue($pivot->role?->is($role));
        $this->assertTrue($pivot->permission?->is($permission));
        $this->assertCount(1, $role->rolePermissions);
        $this->assertCount(1, $permission->rolePermissions);
    }

    public function test_composite_unique_constraint_blocks_duplicate_role_permission_assignments(): void
    {
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $permission = Permission::create(['name' => 'View Invoices', 'slug' => 'invoices.view']);

        RolePermission::create([
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);

        $this->expectException(QueryException::class);

        RolePermission::create([
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_company_membership_resolves_per_company_role_permissions_for_multi_company_user(): void
    {
        $user = User::factory()->create();
        $owner = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $technician = Role::create(['name' => 'Technician', 'slug' => 'technician']);

        $manageInvoices = Permission::create(['name' => 'Manage Invoices', 'slug' => 'invoices.manage']);
        $viewWorkOrders = Permission::create(['name' => 'View Work Orders', 'slug' => 'work_orders.view']);

        $owner->permissions()->sync([$manageInvoices->id, $viewWorkOrders->id]);
        $technician->permissions()->sync([$viewWorkOrders->id]);

        $companyA = Company::create(['name' => 'Company A', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company B', 'status' => 'active']);

        $membershipA = CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $owner->id,
            'status' => 'active',
        ]);
        $membershipB = CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'role_id' => $technician->id,
            'status' => 'active',
        ]);

        $this->assertSame(
            ['invoices.manage', 'work_orders.view'],
            $membershipA->role->permissions()->orderBy('slug')->pluck('slug')->all(),
        );
        $this->assertSame(
            ['work_orders.view'],
            $membershipB->role->permissions()->orderBy('slug')->pluck('slug')->all(),
        );
    }
}
