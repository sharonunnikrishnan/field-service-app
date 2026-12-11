<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureCompanyContext;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantAwareRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_route_group_attaches_company_context_middleware_while_exempting_public_and_account_routes(): void
    {
        $dashboardMiddleware = Route::getRoutes()->getByName('dashboard')?->gatherMiddleware() ?? [];
        $onboardingMiddleware = Route::getRoutes()->getByName('company.onboarding')?->gatherMiddleware() ?? [];
        $profileMiddleware = Route::getRoutes()->getByName('profile.edit')?->gatherMiddleware() ?? [];
        $homeMiddleware = Route::getRoutes()->getByName('home')?->gatherMiddleware() ?? [];

        $this->assertContains('company.context', $dashboardMiddleware);
        $this->assertNotContains('company.context', $onboardingMiddleware);
        $this->assertNotContains('company.context', $profileMiddleware);
        $this->assertNotContains('company.context', $homeMiddleware);

        $this->assertNotContains(EnsureCompanyContext::class, $onboardingMiddleware);
    }

    public function test_user_without_company_can_access_public_onboarding_and_account_settings_but_not_tenant_dashboard(): void
    {
        $this->get(route('home'))->assertOk();

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('company.onboarding'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('company.onboarding'));
    }

    public function test_user_with_active_company_can_access_tenant_dashboard(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Tenant Route Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tenant Route Co');
    }
}
