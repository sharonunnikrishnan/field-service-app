<?php

namespace Tests\Feature;

use App\Livewire\CompanySwitcher;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class CompanySwitchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_switches_active_company_and_updates_session_and_role(): void
    {
        $user = User::factory()->create();
        $ownerRole = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $technicianRole = Role::create(['name' => 'Technician', 'slug' => 'technician']);

        $companyA = Company::create(['name' => 'Alpha Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Co', 'status' => 'active']);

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

        $this->actingAs($user);

        $context = app(CompanyContextService::class);
        $this->assertSame($companyA->id, $context->companyId());
        $this->assertSame('owner', $context->role()?->slug);

        $switched = $context->switchCompany($companyB->id);

        $this->assertSame($companyB->id, $switched->company_id);
        $this->assertSame($companyB->id, Session::get(CompanyContextService::SESSION_KEY));
        $this->assertSame($companyB->id, $context->companyId());
        $this->assertSame('technician', $context->role()?->slug);
    }

    public function test_service_rejects_unauthorized_inactive_or_suspended_company_switch_without_mutating_session(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);

        $activeCompany = Company::create(['name' => 'Primary Co', 'status' => 'active']);
        $unrelatedCompany = Company::create(['name' => 'Other Co', 'status' => 'active']);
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
        $this->assertSame($activeCompany->id, $context->companyId());

        foreach ([0, $unrelatedCompany->id, $suspendedCompany->id, $inactiveMemberCompany->id] as $targetId) {
            try {
                $context->switchCompany($targetId);
                $this->fail("Expected InvalidArgumentException when switching to company {$targetId}.");
            } catch (InvalidArgumentException) {
                $this->assertSame($activeCompany->id, Session::get(CompanyContextService::SESSION_KEY));
                $this->assertSame($activeCompany->id, $context->companyId());
            }
        }
    }

    public function test_service_rejects_guest_or_inactive_user_when_switching(): void
    {
        $inactiveUser = User::factory()->inactive()->create();
        $company = Company::create(['name' => 'Test Co', 'status' => 'active']);

        $context = app(CompanyContextService::class);

        $this->expectException(RuntimeException::class);
        $context->switchCompany($company->id, $inactiveUser);
    }

    public function test_livewire_company_switcher_displays_and_switches_companies(): void
    {
        $user = User::factory()->create();
        $ownerRole = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $staffRole = Role::create(['name' => 'Staff', 'slug' => 'staff']);

        $companyA = Company::create(['name' => 'North Facilities', 'status' => 'active']);
        $companyB = Company::create(['name' => 'South Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'role_id' => $staffRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        Livewire::test(CompanySwitcher::class)
            ->assertSee('North Facilities')
            ->assertSee('South Facilities')
            ->assertSee('company-switcher-trigger')
            ->call('switchCompany', $companyB->id)
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame($companyB->id, Session::get(CompanyContextService::SESSION_KEY));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('South Facilities')
            ->assertSee('Staff');
    }

    public function test_livewire_company_switcher_forbids_unauthorized_switch_attempt(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);

        $ownedCompany = Company::create(['name' => 'Owned Co', 'status' => 'active']);
        $foreignCompany = Company::create(['name' => 'Foreign Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $ownedCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        Livewire::test(CompanySwitcher::class)
            ->assertSee('Owned Co')
            ->assertSee('company-switcher-single')
            ->assertDontSee('company-switcher-trigger')
            ->call('switchCompany', $foreignCompany->id)
            ->assertForbidden();

        $this->assertSame($ownedCompany->id, Session::get(CompanyContextService::SESSION_KEY));
    }
}
