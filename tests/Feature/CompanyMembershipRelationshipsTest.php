<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyMembershipRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_user_and_role_membership_relationships_work(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create([
            'name' => 'Acme Facility Services',
            'email' => 'info@acmefacility.com',
            'country' => 'United States',
            'status' => 'active',
        ]);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->assertTrue($company->isActive());
        $this->assertTrue($membership->isActive());
        $this->assertTrue($membership->company->is($company));
        $this->assertTrue($membership->user->is($user));
        $this->assertTrue($membership->role->is($role));
        $this->assertCount(1, $company->memberships);
        $this->assertCount(1, $user->memberships);
        $this->assertCount(1, $role->memberships);
        $this->assertTrue($user->companies->contains($company));
        $this->assertTrue($company->users->contains($user));
    }

    public function test_active_scopes_filter_companies_and_memberships(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);

        $activeCompany = Company::create(['name' => 'Active Co', 'status' => 'active']);
        $inactiveCompany = Company::create(['name' => 'Suspended Co', 'status' => 'inactive']);

        CompanyMembership::create([
            'company_id' => $activeCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $inactiveCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'inactive',
        ]);

        $this->assertCount(1, Company::active()->get());
        $this->assertTrue(Company::active()->first()?->is($activeCompany));
        $this->assertCount(1, $user->memberships()->active()->get());
    }

    public function test_duplicate_company_membership_for_same_user_is_rejected(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Manager', 'slug' => 'manager']);
        $company = Company::create(['name' => 'Unique Check Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->expectException(QueryException::class);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }
}
