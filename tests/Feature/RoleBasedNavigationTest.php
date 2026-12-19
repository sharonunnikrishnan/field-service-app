<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use App\Services\NavigationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleBasedNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_admin_see_access_and_workspace_navigation_while_manager_and_technician_do_not(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerUser = User::factory()->create();
        $managerUser = User::factory()->create();
        $technicianUser = User::factory()->create();

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $company = Company::create(['name' => 'Nav Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $ownerUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $managerUser->id,
            'role_id' => $managerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $technicianUser->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        // Owner sees both Platform & Access & Workspace links
        $this->actingAs($ownerUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Access &amp; Workspace', false)
            ->assertSee('Team &amp; Roles', false)
            ->assertSee('Roles &amp; Permissions', false)
            ->assertDontSee('nav-company-onboarding');

        // Manager does not have roles.manage -> admin links and group heading are omitted
        $this->actingAs($managerUser);
        app(CompanyContextService::class)->clear();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Access &amp; Workspace', false)
            ->assertDontSee('Roles &amp; Permissions', false)
            ->assertDontSee('Team &amp; Roles', false);

        // Technician does not see admin links or group heading
        $this->actingAs($technicianUser);
        app(CompanyContextService::class)->clear();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Access &amp; Workspace', false)
            ->assertDontSee('Roles &amp; Permissions', false);
    }

    public function test_navigation_updates_when_switching_companies_or_granting_custom_permissions(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $customRole = Role::create(['name' => 'Dispatcher', 'slug' => 'dispatcher']);

        $companyA = Company::create(['name' => 'Owner Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Dispatcher Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'role_id' => $customRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        // Company A (Owner) -> sees Access & Workspace group
        $groupsA = app(NavigationService::class)->groups();
        $this->assertCount(2, $groupsA);
        $this->assertSame('Access & Workspace', $groupsA[1]['heading']);

        // Switch to Company B (custom Dispatcher without roles.manage) -> only Platform group
        app(CompanyContextService::class)->switchCompany($companyB->id);
        $groupsB = app(NavigationService::class)->groups();
        $this->assertCount(1, $groupsB);
        $this->assertSame('Platform', $groupsB[0]['heading']);

        // Grant roles.manage to Dispatcher -> Access & Workspace appears automatically
        $rolesManage = Permission::query()->where('slug', SystemPermission::RolesManage->value)->firstOrFail();
        $customRole->permissions()->sync([$rolesManage->id]);
        app(CompanyContextService::class)->clear();

        $groupsBAfterGrant = app(NavigationService::class)->groups();
        $this->assertCount(2, $groupsBAfterGrant);
        $this->assertSame('Access & Workspace', $groupsBAfterGrant[1]['heading']);
    }

    public function test_user_without_company_sees_onboarding_navigation_instead_of_tenant_routes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('company.onboarding'))
            ->assertOk()
            ->assertSee('nav-company-onboarding')
            ->assertDontSee('nav-dashboard')
            ->assertDontSee('nav-roles')
            ->assertDontSee('nav-members');
    }
}
