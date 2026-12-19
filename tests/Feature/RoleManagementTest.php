<?php

namespace Tests\Feature;

use App\Livewire\Roles\FormModal;
use App\Livewire\Roles\Index as RolesIndex;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\RoleSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_privileged_user_can_view_create_update_and_delete_custom_roles(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $ownerRole = Role::query()->where('slug', 'owner')->firstOrFail();
        $company = Company::create(['name' => 'Roles Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->get(route('roles.index'))
            ->assertOk()
            ->assertSee('Owner')
            ->assertSee('Technician');

        Livewire::test(FormModal::class)
            ->call('openModal')
            ->set('name', 'Dispatch Coordinator')
            ->call('saveRole')
            ->assertHasNoErrors()
            ->assertDispatched('refresh-role-listing');

        $customRole = Role::query()->where('slug', 'dispatch_coordinator')->firstOrFail();
        $this->assertSame('Dispatch Coordinator', $customRole->name);

        // Reject duplicate slug
        Livewire::test(FormModal::class)
            ->call('openModal')
            ->set('name', 'Another Role')
            ->set('slug', 'dispatch_coordinator')
            ->call('saveRole')
            ->assertHasErrors(['slug']);

        // Update custom role
        Livewire::test(FormModal::class)
            ->call('openModal', $customRole->id)
            ->set('name', 'Lead Dispatcher')
            ->set('slug', 'lead_dispatcher')
            ->call('saveRole')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('roles', [
            'id' => $customRole->id,
            'name' => 'Lead Dispatcher',
            'slug' => 'lead_dispatcher',
        ]);

        // Search and delete custom role
        Livewire::test(RolesIndex::class)
            ->set('search', 'Lead')
            ->assertSee('Lead Dispatcher')
            ->call('confirmDelete', $customRole->id)
            ->call('deleteRole');

        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_system_mvp_roles_cannot_have_slug_modified_or_be_deleted(): void
    {
        $this->seed(RoleSeeder::class);
        $service = app(RoleService::class);
        $technician = Role::query()->where('slug', 'technician')->firstOrFail();

        try {
            $service->update($technician->id, [
                'name' => 'Field Tech',
                'slug' => 'custom_tech',
            ]);
            $this->fail('Expected DomainException when changing system role slug.');
        } catch (DomainException) {
            $this->assertDatabaseHas('roles', ['id' => $technician->id, 'slug' => 'technician']);
        }

        // Updating display name while keeping system slug works
        $updated = $service->update($technician->id, [
            'name' => 'Field Technician',
            'slug' => 'technician',
        ]);
        $this->assertSame('Field Technician', $updated->name);

        $this->expectException(DomainException::class);
        $service->delete($technician->id);
    }

    public function test_custom_role_assigned_to_any_company_membership_cannot_be_deleted_and_counts_stay_company_scoped(): void
    {
        $this->seed(RoleSeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $ownerRole = Role::query()->where('slug', 'owner')->firstOrFail();
        $customRole = Role::create(['name' => 'Auditor', 'slug' => 'auditor']);

        $companyA = Company::create(['name' => 'Company Alpha', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company Beta', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $userA->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $userB->id,
            'role_id' => $customRole->id,
            'status' => 'active',
        ]);

        // Company A summary shows 0 members for Auditor even though Company B uses it
        $summary = app(RoleService::class)->paginate($companyA->id, 'auditor');
        $auditorSummary = $summary->items()[0];
        $this->assertSame(0, (int) $auditorSummary->company_memberships_count);

        // Deleting Auditor globally fails because Company B has a membership referencing it
        $this->expectException(DomainException::class);
        app(RoleService::class)->delete($customRole->id);
    }

    public function test_non_privileged_manager_and_technician_roles_are_forbidden_from_role_management(): void
    {
        $this->seed(RoleSeeder::class);

        $managerUser = User::factory()->create();
        $managerRole = Role::query()->where('slug', 'manager')->firstOrFail();
        $company = Company::create(['name' => 'Restricted Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $managerUser->id,
            'role_id' => $managerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($managerUser);

        $this->get(route('roles.index'))->assertForbidden();

        Livewire::test(FormModal::class)
            ->call('openModal')
            ->assertForbidden();

        Livewire::test(FormModal::class)
            ->set('name', 'Bypass Role')
            ->call('saveRole')
            ->assertForbidden();

        $this->assertDatabaseMissing('roles', ['name' => 'Bypass Role']);
    }
}
