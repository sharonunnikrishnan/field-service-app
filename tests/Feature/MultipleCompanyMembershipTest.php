<?php

namespace Tests\Feature;

use App\Concerns\InteractsWithCompanyContext;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class MultipleCompanyMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_company_user_lists_active_companies_and_isolates_per_company_roles(): void
    {
        $user = User::factory()->create();
        $ownerRole = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $technicianRole = Role::create(['name' => 'Technician', 'slug' => 'technician']);

        $companyA = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Maintenance', 'status' => 'active']);
        $unrelatedCompany = Company::create(['name' => 'Gamma Corp', 'status' => 'active']);

        $membershipA = CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $membershipB = CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        $this->assertTrue($context->hasMultipleCompanies());
        $this->assertSame(
            [$membershipA->id, $membershipB->id],
            $context->accessibleMemberships()->pluck('id')->all(),
        );
        $this->assertSame(
            [$companyA->id, $companyB->id],
            $context->accessibleCompanies()->pluck('id')->all(),
        );

        $this->assertTrue($context->belongsToCompany($companyA->id));
        $this->assertTrue($context->belongsToCompany($companyB->id));
        $this->assertFalse($context->belongsToCompany($unrelatedCompany->id));
        $this->assertFalse($context->belongsToCompany(0));

        $this->assertSame('owner', $context->membershipForCompany($companyA->id)?->role?->slug);
        $this->assertSame('technician', $context->membershipForCompany($companyB->id)?->role?->slug);
        $this->assertNull($context->membershipForCompany($unrelatedCompany->id));
    }

    public function test_inactive_memberships_and_inactive_companies_are_excluded_from_accessible_lists(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);

        $activeCompany = Company::create(['name' => 'Active Co', 'status' => 'active']);
        $suspendedCompany = Company::create(['name' => 'Suspended Co', 'status' => 'suspended']);
        $inactiveMemberCompany = Company::create(['name' => 'Inactive Member Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $activeCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $suspendedCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $inactiveMemberCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'inactive',
        ]);

        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        $this->assertFalse($context->hasMultipleCompanies());
        $this->assertCount(1, $context->accessibleMemberships());
        $this->assertSame([$activeCompany->id], $context->accessibleCompanies()->pluck('id')->all());
        $this->assertTrue($context->belongsToCompany($activeCompany->id));
        $this->assertFalse($context->belongsToCompany($suspendedCompany->id));
        $this->assertFalse($context->belongsToCompany($inactiveMemberCompany->id));
    }

    public function test_zero_company_and_inactive_users_return_empty_accessible_collections(): void
    {
        $zeroCompanyUser = User::factory()->create();
        $inactiveUser = User::factory()->inactive()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Blocked User Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $inactiveUser->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $context = app(CompanyContextService::class);

        $this->assertCount(0, $context->accessibleMemberships($zeroCompanyUser));
        $this->assertCount(0, $context->accessibleCompanies($zeroCompanyUser));
        $this->assertFalse($context->hasMultipleCompanies($zeroCompanyUser));

        $this->assertCount(0, $context->accessibleMemberships($inactiveUser));
        $this->assertFalse($context->belongsToCompany($company->id, $inactiveUser));
    }

    public function test_livewire_concern_exposes_multi_company_helpers(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Staff', 'slug' => 'staff']);
        $companyOne = Company::create(['name' => 'North Hub', 'status' => 'active']);
        $companyTwo = Company::create(['name' => 'South Hub', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyOne->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyTwo->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $component = new class extends Component
        {
            use InteractsWithCompanyContext;

            public int $probeCompanyId = 0;

            public function render(): string
            {
                return sprintf(
                    '<div>multi:%s|count:%d|companies:%s|belongs:%s</div>',
                    $this->hasMultipleCompanies() ? 'yes' : 'no',
                    $this->accessibleMemberships()->count(),
                    $this->accessibleCompanies()->pluck('name')->implode(','),
                    $this->belongsToCompany($this->probeCompanyId) ? 'yes' : 'no',
                );
            }
        };

        Livewire::test($component::class, ['probeCompanyId' => $companyTwo->id])
            ->assertSee('multi:yes|count:2|companies:North Hub,South Hub|belongs:yes');
    }
}
