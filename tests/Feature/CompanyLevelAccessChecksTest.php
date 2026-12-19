<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CompanyLevelAccessChecksTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_and_zero_company_users_fail_company_level_policy_checks(): void
    {
        $this->seed(PermissionSeeder::class);

        $zeroCompanyUser = User::factory()->create();
        $inactiveUser = User::factory()->inactive()->create();
        $company = Company::create(['name' => 'Target Co', 'status' => 'active']);

        // Active user with 0 companies can create (onboard) a company, but cannot access tenant policies
        $this->actingAs($zeroCompanyUser);
        $this->assertTrue(Gate::allows('create', Company::class));
        $this->assertFalse(Gate::allows('viewAny', Company::class));
        $this->assertFalse(Gate::allows('view', $company));
        $this->assertFalse(Gate::allows('switch', $company));
        $this->assertFalse(Gate::allows('viewAny', Customer::class));
        $this->assertFalse(Gate::allows('viewAny', Role::class));

        // Inactive user is denied even on Company::create
        $this->actingAs($inactiveUser);
        app(CompanyContextService::class)->clear();
        $this->assertFalse(Gate::allows('create', Company::class));
        $this->assertFalse(Gate::allows('viewAny', Company::class));
        $this->assertFalse(Gate::allows('viewAny', WorkOrder::class));
    }

    public function test_company_policy_enforces_active_membership_and_settings_permission_per_company(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Co', 'status' => 'active']);
        $foreignCompany = Company::create(['name' => 'Gamma Co', 'status' => 'active']);
        $suspendedCompany = Company::create(['name' => 'Suspended Co', 'status' => 'suspended']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $suspendedCompany->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        // Active in Company A (Owner)
        $this->assertTrue(Gate::allows('viewAny', Company::class));
        $this->assertTrue(Gate::allows('view', $companyA));
        $this->assertTrue(Gate::allows('view', $companyB));
        $this->assertTrue(Gate::allows('switch', $companyB));
        $this->assertTrue(Gate::allows('update', $companyA));
        $this->assertTrue(Gate::allows('manageSettings', $companyA));

        // Cannot manage settings of Company B while Company A is active, nor unrelated/suspended companies
        $this->assertFalse(Gate::allows('update', $companyB));
        $this->assertFalse(Gate::allows('manageSettings', $companyB));
        $this->assertFalse(Gate::allows('view', $foreignCompany));
        $this->assertFalse(Gate::allows('switch', $foreignCompany));
        $this->assertFalse(Gate::allows('view', $suspendedCompany));
        $this->assertFalse(Gate::allows('switch', $suspendedCompany));
        $this->assertFalse(Gate::allows('delete', $companyA));

        // Switch to Company B (Technician) -> class-level & settings checks downgrade immediately
        app(CompanyContextService::class)->switchCompany($companyB->id);

        $this->assertFalse(Gate::allows('update', $companyB));
        $this->assertFalse(Gate::allows('manageSettings', $companyB));
        $this->assertFalse(Gate::allows('viewAny', Customer::class));
        $this->assertFalse(Gate::allows('viewAny', Invoice::class));
        $this->assertFalse(Gate::allows('viewAny', Role::class));
        $this->assertTrue(Gate::allows('viewAny', WorkOrder::class));
    }

    public function test_suspended_company_or_deactivated_membership_is_rejected_even_if_loaded_in_memory(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Transient Co', 'status' => 'active']);
        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);
        $this->assertTrue(Gate::allows('viewAny', Invoice::class));

        // Simulate in-memory membership status revocation mid-request
        $membership = app(CompanyContextService::class)->membership($user);
        $this->assertNotNull($membership);
        $membership->status = 'inactive';

        $this->assertFalse(Gate::allows('viewAny', Invoice::class));
        $this->assertFalse(Gate::allows('viewAny', Company::class));

        // Restore membership status, suspend company in-memory
        $membership->status = 'active';
        $company->status = 'suspended';
        $membership->setRelation('company', $company);

        $this->assertFalse(Gate::allows('viewAny', Invoice::class));
        $this->assertFalse(Gate::allows('manageSettings', $company));
    }
}
