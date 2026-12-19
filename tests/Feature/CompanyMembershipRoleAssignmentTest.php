<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use App\Services\CompanyMembershipService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyMembershipRoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_company_members_and_assign_role_without_affecting_other_companies(): void
    {
        $this->seed(RoleSeeder::class);

        $ownerUser = User::factory()->create(['name' => 'Alice Owner']);
        $memberUser = User::factory()->create(['name' => 'Bob Field']);
        $foreignUser = User::factory()->create(['name' => 'Charlie External']);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Operations', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Operations', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $ownerUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $membershipA = CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $memberUser->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        // Same user holds Technician in Company B; reassigning in Company A must not alter Company B.
        $membershipB = CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $memberUser->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $foreignUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($ownerUser);

        $this->get(route('members.index'))
            ->assertOk()
            ->assertSee('Alice Owner')
            ->assertSee('Bob Field')
            ->assertDontSee('Charlie External');

        Livewire::test(MembershipsIndex::class)
            ->set("selectedRoles.{$membershipA->id}", $managerRole->id)
            ->call('assignRole', $membershipA->id)
            ->assertHasNoErrors();

        $this->assertSame($managerRole->id, $membershipA->fresh()?->role_id);
        $this->assertSame($technicianRole->id, $membershipB->fresh()?->role_id);
    }

    public function test_admin_cannot_promote_to_owner_or_modify_owner_membership(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerUser = User::factory()->create();
        $adminUser = User::factory()->create();
        $techUser = User::factory()->create();

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $adminRole = Role::query()->where('slug', CompanyRole::Admin->value)->firstOrFail();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $company = Company::create(['name' => 'Privilege Guard Co', 'status' => 'active']);

        $ownerMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $ownerUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $adminMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $adminUser->id,
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);
        $techMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $techUser->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $service = app(CompanyMembershipService::class);

        // Admin cannot assign Owner role to Technician
        try {
            $service->assignRole($company->id, $techMembership->id, $ownerRole->id, $adminMembership);
            $this->fail('Expected DomainException when Admin attempts to assign Owner role.');
        } catch (DomainException) {
            $this->assertSame($technicianRole->id, $techMembership->fresh()?->role_id);
        }

        // Admin cannot demote Owner
        try {
            $service->assignRole($company->id, $ownerMembership->id, $managerRole->id, $adminMembership);
            $this->fail('Expected DomainException when Admin attempts to demote Owner.');
        } catch (DomainException) {
            $this->assertSame($ownerRole->id, $ownerMembership->fresh()?->role_id);
        }

        // Admin CAN promote Technician to Manager
        $updated = $service->assignRole($company->id, $techMembership->id, $managerRole->id, $adminMembership);
        $this->assertSame($managerRole->id, $updated->role_id);
    }

    public function test_last_active_owner_cannot_be_demoted_until_another_owner_exists(): void
    {
        $this->seed(RoleSeeder::class);

        $firstOwner = User::factory()->create();
        $secondUser = User::factory()->create();

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $adminRole = Role::query()->where('slug', CompanyRole::Admin->value)->firstOrFail();

        $company = Company::create(['name' => 'Owner Continuity Co', 'status' => 'active']);

        $firstMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $firstOwner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $secondMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $secondUser->id,
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);

        $service = app(CompanyMembershipService::class);

        // Cannot demote sole Owner
        try {
            $service->assignRole($company->id, $firstMembership->id, $adminRole->id, $firstMembership);
            $this->fail('Expected DomainException when demoting sole active Owner.');
        } catch (DomainException) {
            $this->assertSame($ownerRole->id, $firstMembership->fresh()?->role_id);
        }

        // Promote second member to Owner, then demoting first Owner succeeds and clears cached role context
        $service->assignRole($company->id, $secondMembership->id, $ownerRole->id, $firstMembership);
        $this->actingAs($firstOwner);
        $context = app(CompanyContextService::class);
        $this->assertSame('owner', $context->role()?->slug);

        $service->assignRole($company->id, $firstMembership->id, $adminRole->id, $firstMembership);
        $this->assertSame('admin', $context->role()?->slug);
    }

    public function test_cross_company_membership_role_assignment_and_unprivileged_access_are_blocked(): void
    {
        $this->seed(RoleSeeder::class);

        $managerUser = User::factory()->create();
        $foreignUser = User::factory()->create();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Tenant One', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Tenant Two', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $managerUser->id,
            'role_id' => $managerRole->id,
            'status' => 'active',
        ]);
        $foreignMembership = CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $foreignUser->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($managerUser);

        $this->get(route('members.index'))->assertForbidden();

        Livewire::test(MembershipsIndex::class)->assertForbidden();

        $managerMembership = CompanyMembership::query()
            ->where('company_id', $companyA->id)
            ->where('user_id', $managerUser->id)
            ->firstOrFail();

        try {
            app(CompanyMembershipService::class)->assignRole(
                $companyA->id,
                $foreignMembership->id,
                $managerRole->id,
                $managerMembership,
            );
            $this->fail('Expected ModelNotFoundException for cross-company membership.');
        } catch (ModelNotFoundException) {
            $this->assertSame($technicianRole->id, $foreignMembership->fresh()?->role_id);
        }

        $this->expectException(DomainException::class);
        app(CompanyMembershipService::class)->assignRole(
            $companyA->id,
            $managerMembership->id,
            $technicianRole->id,
            $managerMembership,
        );
    }
}
