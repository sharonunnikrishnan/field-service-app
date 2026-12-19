<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\CompanySwitcher;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Livewire\Onboarding\CreateCompany;
use App\Livewire\Roles\FormModal;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Roles\ManagePermissionsModal;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireActionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_locked_properties_cannot_be_tampered_with_from_client_requests(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $company = Company::create(['name' => 'Locked Props Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Tampering with FormModal::$roleId is blocked by Livewire #[Locked]
        try {
            Livewire::test(FormModal::class)
                ->set('roleId', $technicianRole->id);
            $this->fail('Expected CannotUpdateLockedPropertyException for FormModal::$roleId.');
        } catch (CannotUpdateLockedPropertyException) {
            $this->assertTrue(true);
        }

        // Tampering with ManagePermissionsModal::$roleId is blocked by Livewire #[Locked]
        try {
            Livewire::test(ManagePermissionsModal::class)
                ->set('roleId', $technicianRole->id);
            $this->fail('Expected CannotUpdateLockedPropertyException for ManagePermissionsModal::$roleId.');
        } catch (CannotUpdateLockedPropertyException) {
            $this->assertTrue(true);
        }

        // Tampering with Roles\Index::$deleteRoleId is blocked by Livewire #[Locked]
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(RolesIndex::class)
            ->set('deleteRoleId', $technicianRole->id);
    }

    public function test_unauthorized_roles_are_forbidden_across_all_livewire_actions(): void
    {
        $this->seed(PermissionSeeder::class);

        $technician = User::factory()->create();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $company = Company::create(['name' => 'Action Auth Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $technician->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($technician);

        Livewire::test(RolesIndex::class)->assertForbidden();
        Livewire::test(MembershipsIndex::class)->assertForbidden();

        Livewire::test(FormModal::class)
            ->call('openModal')
            ->assertForbidden();

        Livewire::test(FormModal::class)
            ->call('openModal', $technicianRole->id)
            ->assertForbidden();

        Livewire::test(FormModal::class)
            ->set('name', 'Unauthorized Custom')
            ->call('saveRole')
            ->assertForbidden();

        Livewire::test(ManagePermissionsModal::class)
            ->call('openModal', $technicianRole->id)
            ->assertForbidden();

        Livewire::test(ManagePermissionsModal::class)
            ->call('savePermissions')
            ->assertForbidden();
    }

    public function test_memberships_index_action_forbids_cross_company_role_assignment_via_policy(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerA = User::factory()->create();
        $foreignUser = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Company A', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Company B', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $ownerA->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $foreignMembership = CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $foreignUser->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($ownerA);

        Livewire::test(MembershipsIndex::class)
            ->set("selectedRoles.{$foreignMembership->id}", $managerRole->id)
            ->call('assignRole', $foreignMembership->id)
            ->assertForbidden();

        $this->assertSame($technicianRole->id, $foreignMembership->fresh()?->role_id);
    }

    public function test_onboarding_and_company_switcher_livewire_actions_enforce_company_policies(): void
    {
        $this->seed(PermissionSeeder::class);

        $inactiveUser = User::factory()->inactive()->create();
        $this->actingAs($inactiveUser);

        Livewire::test(CreateCompany::class)->assertForbidden();

        $activeUser = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $activeCompany = Company::create(['name' => 'Own Co', 'status' => 'active']);
        $suspendedCompany = Company::create(['name' => 'Suspended Co', 'status' => 'suspended']);
        $foreignCompany = Company::create(['name' => 'Foreign Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $activeCompany->id,
            'user_id' => $activeUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $suspendedCompany->id,
            'user_id' => $activeUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($activeUser);

        Livewire::test(CompanySwitcher::class)
            ->call('switchCompany', $suspendedCompany->id)
            ->assertForbidden();

        Livewire::test(CompanySwitcher::class)
            ->call('switchCompany', $foreignCompany->id)
            ->assertForbidden();
    }
}
