<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Livewire\Roles\ManagePermissionsModal;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_seeder_populates_canonical_permissions_and_role_mappings_idempotently(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(PermissionSeeder::class);

        $this->assertDatabaseCount('permissions', count(SystemPermission::cases()));
        $this->assertDatabaseCount('roles', count(CompanyRole::cases()));

        $owner = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $admin = Role::query()->where('slug', CompanyRole::Admin->value)->firstOrFail();
        $manager = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technician = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $this->assertCount(33, $owner->permissions);
        $this->assertCount(33, $admin->permissions);
        $this->assertCount(count(SystemPermission::defaultSlugsFor(CompanyRole::Manager)), $manager->permissions);
        $this->assertCount(count(SystemPermission::defaultSlugsFor(CompanyRole::Technician)), $technician->permissions);
    }

    public function test_permission_service_groups_permissions_and_protects_system_and_assigned_permissions(): void
    {
        $this->seed(PermissionSeeder::class);

        $service = app(PermissionService::class);

        $grouped = $service->allGroupedByModule();
        $this->assertArrayHasKey('Users & Access', $grouped);
        $this->assertArrayHasKey('Work Orders & Reports', $grouped);

        $rolesManage = Permission::query()->where('slug', SystemPermission::RolesManage->value)->firstOrFail();

        // System permission slug immutability
        try {
            $service->update($rolesManage->id, ['name' => 'Manage Access', 'slug' => 'custom.slug']);
            $this->fail('Expected DomainException when changing system permission slug.');
        } catch (DomainException) {
            $this->assertDatabaseHas('permissions', ['id' => $rolesManage->id, 'slug' => 'roles.manage']);
        }

        // System permission deletion protection
        try {
            $service->delete($rolesManage->id);
            $this->fail('Expected DomainException when deleting system permission.');
        } catch (DomainException) {
            $this->assertDatabaseHas('permissions', ['id' => $rolesManage->id]);
        }

        // Custom permission create, assigned delete guard, and clean deletion when unassigned
        $customPermission = $service->create(['name' => 'Export Reports', 'slug' => 'reports.export']);
        $technician = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $service->syncRolePermissions($technician->id, [$customPermission->id]);
        $this->assertTrue($technician->fresh()?->permissions->contains($customPermission));

        try {
            $service->delete($customPermission->id);
            $this->fail('Expected DomainException when deleting an assigned permission.');
        } catch (DomainException) {
            $this->assertDatabaseHas('permissions', ['id' => $customPermission->id]);
        }

        $service->syncRolePermissions($technician->id, []);
        $service->delete($customPermission->id);
        $this->assertDatabaseMissing('permissions', ['id' => $customPermission->id]);
    }

    public function test_owner_role_permissions_cannot_be_restricted(): void
    {
        $this->seed(PermissionSeeder::class);
        $owner = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();

        $this->expectException(DomainException::class);
        app(PermissionService::class)->syncRolePermissions($owner->id, []);
    }

    public function test_privileged_user_can_sync_non_owner_role_permissions_via_livewire_modal(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerUser = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $company = Company::create(['name' => 'Permissions Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $ownerUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $customersView = Permission::query()->where('slug', SystemPermission::CustomersView->value)->firstOrFail();
        $workOrdersView = Permission::query()->where('slug', SystemPermission::WorkOrdersView->value)->firstOrFail();

        $this->actingAs($ownerUser);

        Livewire::test(ManagePermissionsModal::class)
            ->call('openModal', $technicianRole->id)
            ->assertSet('roleId', $technicianRole->id)
            ->assertSet('isOwnerRole', false)
            ->set('selectedPermissionIds', [$workOrdersView->id, $customersView->id])
            ->call('savePermissions')
            ->assertHasNoErrors()
            ->assertDispatched('refresh-role-listing');

        $this->assertSame(
            [$customersView->id, $workOrdersView->id],
            $technicianRole->permissions()->orderBy('permissions.id')->pluck('permissions.id')->all(),
        );
    }

    public function test_non_privileged_user_is_forbidden_from_managing_role_permissions(): void
    {
        $this->seed(PermissionSeeder::class);

        $managerUser = User::factory()->create();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $company = Company::create(['name' => 'Forbidden Matrix Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $managerUser->id,
            'role_id' => $managerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($managerUser);

        Livewire::test(ManagePermissionsModal::class)
            ->call('openModal', $technicianRole->id)
            ->assertForbidden();

        Livewire::test(ManagePermissionsModal::class)
            ->set('selectedPermissionIds', [])
            ->call('savePermissions')
            ->assertForbidden();
    }
}
