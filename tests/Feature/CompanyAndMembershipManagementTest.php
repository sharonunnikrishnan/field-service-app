<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\Companies\Settings as CompanySettings;
use App\Livewire\Memberships\FormModal as MemberFormModal;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use App\Services\CompanyMembershipService;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyAndMembershipManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_profile_settings_updates_active_company_and_enforces_rbac_and_isolation(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();

        $owner = User::factory()->create();
        $manager = User::factory()->create();

        $companyA = Company::create(['name' => 'Alpha Facilities', 'country' => 'India', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Facilities', 'country' => 'India', 'status' => 'active']);

        CompanyMembership::create(['company_id' => $companyA->id, 'user_id' => $owner->id, 'role_id' => $ownerRole->id, 'status' => 'active']);
        CompanyMembership::create(['company_id' => $companyA->id, 'user_id' => $manager->id, 'role_id' => $managerRole->id, 'status' => 'active']);
        CompanyMembership::create(['company_id' => $companyB->id, 'user_id' => $owner->id, 'role_id' => $ownerRole->id, 'status' => 'active']);

        // Manager cannot view or edit Company Profile
        $this->actingAs($manager);
        $this->get(route('company.settings'))->assertForbidden();
        Livewire::test(CompanySettings::class)->assertForbidden();

        // Owner sees Company Profile nav link, loads settings, and saves changes
        $this->actingAs($owner);
        app(CompanyContextService::class)->clear();

        $this->get(route('company.settings'))
            ->assertOk()
            ->assertSee('data-test="nav-company-settings"', false)
            ->assertSee('Alpha Facilities');

        // Validation failure blocks empty company name
        Livewire::test(CompanySettings::class)
            ->set('name', '')
            ->set('email', 'not-an-email')
            ->call('save')
            ->assertHasErrors(['name', 'email']);

        Livewire::test(CompanySettings::class)
            ->set('name', 'Alpha Facilities Pvt Ltd')
            ->set('email', 'OPS@ALPHA.EXAMPLE')
            ->set('phone', '+91 98200 11223')
            ->set('address', 'Plot 12, Sector 5')
            ->set('city', 'Pune')
            ->set('state', 'Maharashtra')
            ->set('country', 'India')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('company-saved');

        $companyA->refresh();
        $companyB->refresh();

        $this->assertSame('Alpha Facilities Pvt Ltd', $companyA->name);
        $this->assertSame('ops@alpha.example', $companyA->email);
        $this->assertSame('Pune', $companyA->city);
        $this->assertSame('Beta Facilities', $companyB->name);

        // Tampered company_id query parameter is rejected
        $this->get(route('company.settings', ['company_id' => $companyB->id]))->assertForbidden();
    }

    public function test_owner_and_admin_can_add_existing_and_new_team_members_with_privilege_and_duplicate_guards(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $adminRole = Role::query()->where('slug', CompanyRole::Admin->value)->firstOrFail();
        $techRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $existingUser = User::factory()->create(['name' => 'Maya Existing', 'email' => 'maya@example.com', 'status' => 'active']);
        $inactiveUser = User::factory()->inactive()->create(['email' => 'disabled@example.com']);

        $companyA = Company::create(['name' => 'North Hub', 'status' => 'active']);
        $companyB = Company::create(['name' => 'South Hub', 'status' => 'active']);

        CompanyMembership::create(['company_id' => $companyA->id, 'user_id' => $owner->id, 'role_id' => $ownerRole->id, 'status' => 'active']);
        CompanyMembership::create(['company_id' => $companyA->id, 'user_id' => $admin->id, 'role_id' => $adminRole->id, 'status' => 'active']);
        CompanyMembership::create(['company_id' => $companyB->id, 'user_id' => $existingUser->id, 'role_id' => $techRole->id, 'status' => 'active']);

        $this->actingAs($owner);

        // 1. Add existing active user without requiring a new password
        Livewire::test(MemberFormModal::class)
            ->call('openModal')
            ->set('email', 'maya@example.com')
            ->set('roleId', $techRole->id)
            ->set('status', 'active')
            ->call('saveMember')
            ->assertHasNoErrors()
            ->assertDispatched('refresh-membership-listing');

        $this->assertDatabaseHas('company_memberships', [
            'company_id' => $companyA->id,
            'user_id' => $existingUser->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        // 2. Duplicate addition in same company shows toast error and avoids second row
        Livewire::test(MemberFormModal::class)
            ->set('email', 'maya@example.com')
            ->set('roleId', $adminRole->id)
            ->call('saveMember')
            ->assertDispatched('toast-show', dataset: ['variant' => 'danger']);

        $this->assertSame(1, CompanyMembership::query()->where('company_id', $companyA->id)->where('user_id', $existingUser->id)->count());

        // 3. Provision brand-new user account + membership atomically
        Livewire::test(MemberFormModal::class)
            ->set('email', 'newtech@example.com')
            ->set('name', 'Liam NewTech')
            ->set('phone', '9988776655')
            ->set('password', 'Password123!')
            ->set('roleId', $techRole->id)
            ->set('status', 'active')
            ->call('saveMember')
            ->assertHasNoErrors();

        $newUser = User::query()->where('email', 'newtech@example.com')->firstOrFail();
        $this->assertDatabaseHas('company_memberships', [
            'company_id' => $companyA->id,
            'user_id' => $newUser->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        // 4. Inactive global user cannot be added
        Livewire::test(MemberFormModal::class)
            ->set('email', $inactiveUser->email)
            ->set('roleId', $techRole->id)
            ->call('saveMember')
            ->assertDispatched('toast-show', dataset: ['variant' => 'danger']);

        // 5. Admin cannot escalate a new member to Owner
        $this->actingAs($admin);
        app(CompanyContextService::class)->clear();

        $adminMembership = CompanyMembership::query()
            ->where('company_id', $companyA->id)
            ->where('user_id', $admin->id)
            ->firstOrFail();

        $this->expectException(DomainException::class);
        app(CompanyMembershipService::class)->addMember($companyA->id, [
            'name' => 'Sneaky Owner',
            'email' => 'sneaky@example.com',
            'password' => 'Password123!',
            'role_id' => $ownerRole->id,
        ], $adminMembership);
    }

    public function test_membership_listing_supports_filters_sorting_status_toggle_removal_and_tenant_isolation(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $adminRole = Role::query()->where('slug', CompanyRole::Admin->value)->firstOrFail();
        $techRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $owner = User::factory()->create(['name' => 'Aaron Owner']);
        $admin = User::factory()->create(['name' => 'Brianna Admin']);
        $tech = User::factory()->create(['name' => 'Zack Tech']);
        $foreign = User::factory()->create(['name' => 'Foreign Member']);

        $companyA = Company::create(['name' => 'Main Tenant', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Other Tenant', 'status' => 'active']);

        $ownerMembership = CompanyMembership::create(['company_id' => $companyA->id, 'user_id' => $owner->id, 'role_id' => $ownerRole->id, 'status' => 'active']);
        $adminMembership = CompanyMembership::create(['company_id' => $companyA->id, 'user_id' => $admin->id, 'role_id' => $adminRole->id, 'status' => 'active']);
        $techMembership = CompanyMembership::create(['company_id' => $companyA->id, 'user_id' => $tech->id, 'role_id' => $techRole->id, 'status' => 'active']);

        // Tech also works in Company B; removing in Company A preserves global User & Company B membership.
        $techMembershipB = CompanyMembership::create(['company_id' => $companyB->id, 'user_id' => $tech->id, 'role_id' => $techRole->id, 'status' => 'active']);
        $foreignMembership = CompanyMembership::create(['company_id' => $companyB->id, 'user_id' => $foreign->id, 'role_id' => $ownerRole->id, 'status' => 'active']);

        $this->actingAs($owner);

        // Role filter & sorting by name
        Livewire::test(MembershipsIndex::class)
            ->call('sortBy', 'name')
            ->assertSeeInOrder(['Aaron Owner', 'Brianna Admin', 'Zack Tech'])
            ->call('sortBy', 'name')
            ->assertSeeInOrder(['Zack Tech', 'Brianna Admin', 'Aaron Owner'])
            ->set('roleFilter', (string) $techRole->id)
            ->assertSee('Zack Tech')
            ->assertDontSee('Brianna Admin')
            ->call('resetFilters')
            ->assertSee('Brianna Admin');

        // Toggle tech status inactive -> status filter shows inactive member
        Livewire::test(MembershipsIndex::class)
            ->call('toggleStatus', $techMembership->id)
            ->assertDispatched('toast-show', dataset: ['variant' => 'success']);

        $this->assertSame('inactive', $techMembership->fresh()?->status);

        Livewire::test(MembershipsIndex::class)
            ->call('setStatus', 'inactive')
            ->assertSee('Zack Tech')
            ->assertDontSee('Aaron Owner');

        // Sole Owner cannot deactivate or remove themselves
        Livewire::test(MembershipsIndex::class)
            ->call('toggleStatus', $ownerMembership->id)
            ->assertDispatched('toast-show', dataset: ['variant' => 'danger']);

        $this->assertSame('active', $ownerMembership->fresh()?->status);

        // Foreign company membership status toggle / delete returns 403
        Livewire::test(MembershipsIndex::class)
            ->call('toggleStatus', $foreignMembership->id)
            ->assertForbidden();

        Livewire::test(MembershipsIndex::class)
            ->call('confirmRemove', $foreignMembership->id)
            ->assertForbidden();

        // Owner removes tech from Company A cleanly without deleting global User or Company B membership
        Livewire::test(MembershipsIndex::class)
            ->call('confirmRemove', $techMembership->id)
            ->assertSet('removeMembershipId', $techMembership->id)
            ->call('removeMember')
            ->assertDispatched('member-deleted')
            ->assertSet('removeMembershipId', null);

        $this->assertDatabaseMissing('company_memberships', ['id' => $techMembership->id]);
        $this->assertDatabaseHas('users', ['id' => $tech->id]);
        $this->assertDatabaseHas('company_memberships', ['id' => $techMembershipB->id, 'status' => 'active']);
        $this->assertDatabaseHas('company_memberships', ['id' => $adminMembership->id, 'status' => 'active']);
    }
}
