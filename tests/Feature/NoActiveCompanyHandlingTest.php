<?php

namespace Tests\Feature;

use App\Livewire\Onboarding\CreateCompany;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use App\Services\CompanyOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class NoActiveCompanyHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_active_company_triggers_onboarding_state_and_empty_banners(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        $this->assertFalse($context->hasCompany());
        $this->assertTrue($context->needsCompanyOnboarding());
        $this->assertNull($context->companyId());

        $this->get(route('dashboard'))
            ->assertRedirect(route('company.onboarding'));

        $this->get(route('company.onboarding'))
            ->assertOk()
            ->assertSee('No active company')
            ->assertSee('Set up company')
            ->assertSee('Set Up Your Company Workspace')
            ->assertSee(route('company.onboarding', absolute: false));
    }

    public function test_user_with_only_suspended_or_inactive_memberships_needs_onboarding_and_clears_stale_session(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $suspendedCompany = Company::create(['name' => 'Suspended Co', 'status' => 'suspended']);
        $inactiveMemberCompany = Company::create(['name' => 'Paused Co', 'status' => 'active']);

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

        Session::put(CompanyContextService::SESSION_KEY, $suspendedCompany->id);
        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        $this->assertFalse($context->hasCompany());
        $this->assertTrue($context->needsCompanyOnboarding());
        $this->assertNull(Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_verified_user_can_create_initial_company_via_onboarding_component(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('company.onboarding'))
            ->assertOk()
            ->assertSee('Set Up Your Company Workspace');

        Livewire::test(CreateCompany::class)
            ->set('name', 'Apex Facility Solutions')
            ->set('email', 'ops@apex.example')
            ->set('phone', '+91 98765 00000')
            ->set('city', 'Bengaluru')
            ->set('state', 'Karnataka')
            ->set('country', 'India')
            ->call('createCompany')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $company = Company::query()->where('name', 'Apex Facility Solutions')->firstOrFail();

        $this->assertSame('active', $company->status);
        $this->assertSame($company->id, Session::get(CompanyContextService::SESSION_KEY));

        $membership = CompanyMembership::query()
            ->with('role')
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->assertSame('active', $membership->status);
        $this->assertSame('owner', $membership->role?->slug);

        $context = app(CompanyContextService::class);
        $context->clear();

        $this->assertTrue($context->hasCompany());
        $this->assertFalse($context->needsCompanyOnboarding());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Apex Facility Solutions')
            ->assertDontSee('No Active Company Selected');
    }

    public function test_onboarding_validates_required_company_name(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateCompany::class)
            ->set('name', '')
            ->call('createCompany')
            ->assertHasErrors(['name' => ['required']]);

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_inactive_user_cannot_create_company_and_does_not_trigger_onboarding_flag(): void
    {
        $inactiveUser = User::factory()->inactive()->create();

        $context = app(CompanyContextService::class);
        $this->assertFalse($context->needsCompanyOnboarding($inactiveUser));

        $this->expectException(RuntimeException::class);
        app(CompanyOnboardingService::class)->createCompanyForUser($inactiveUser, [
            'name' => 'Blocked Org',
            'country' => 'India',
        ]);
    }
}
