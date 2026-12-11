<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureCompanyContext;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyContextMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', EnsureCompanyContext::class])
            ->get('/_test/tenant-protected', fn () => response()->json([
                'company_id' => app(CompanyContextService::class)->requireCompanyId(),
            ]));

        Route::middleware(['web', 'company.context', 'verified', 'auth'])
            ->get('/_test/tenant-alias-priority', fn () => response()->json([
                'company_id' => app(CompanyContextService::class)->requireCompanyId(),
            ]));

        Route::middleware(['web', 'auth', 'verified', 'company.context'])
            ->get('/_test/companies/{company}/summary', fn () => response()->json([
                'company_id' => app(CompanyContextService::class)->requireCompanyId(),
            ]));
    }

    public function test_unauthenticated_request_is_redirected_to_login_or_returns_401_for_json(): void
    {
        $this->get('/_test/tenant-protected')
            ->assertRedirect(route('login'));

        $this->getJson('/_test/tenant-protected')
            ->assertUnauthorized();
    }

    public function test_inactive_user_is_forbidden_and_session_context_is_cleared(): void
    {
        $user = User::factory()->inactive()->create();
        Session::put(CompanyContextService::SESSION_KEY, 999);

        $this->actingAs($user)
            ->get('/_test/tenant-protected')
            ->assertForbidden();

        $this->assertNull(Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_authenticated_user_without_active_company_is_redirected_to_onboarding_or_forbidden_for_json(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/_test/tenant-protected')
            ->assertRedirect(route('company.onboarding'));

        $this->actingAs($user)
            ->getJson('/_test/tenant-protected')
            ->assertForbidden();
    }

    public function test_authenticated_user_with_active_company_resolves_context_and_proceeds(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Middleware Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->getJson('/_test/tenant-protected')
            ->assertOk()
            ->assertJson(['company_id' => $company->id]);

        $this->assertSame($company->id, Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_company_context_alias_is_registered_with_proper_priority_and_livewire_persistence(): void
    {
        $this->assertContains(EnsureCompanyContext::class, Livewire::getPersistentMiddleware());

        $unverifiedUser = User::factory()->unverified()->create();

        $this->actingAs($unverifiedUser)
            ->get('/_test/tenant-alias-priority')
            ->assertRedirect(route('verification.notice'));

        $activeUser = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Alias Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $activeUser->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($activeUser)
            ->getJson('/_test/tenant-alias-priority')
            ->assertOk()
            ->assertJson(['company_id' => $company->id]);
    }

    public function test_middleware_revalidates_revoked_membership_before_resolving_cached_context(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $companyA = Company::create(['name' => 'Revoked Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Fallback Co', 'status' => 'active']);

        $membershipA = CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        // Prime memoized context on Company A, then revoke Membership A before middleware runs.
        $context = app(CompanyContextService::class);
        $this->assertSame($companyA->id, $context->resolve($user)?->company_id);

        $membershipA->update(['status' => 'inactive']);

        $this->getJson('/_test/tenant-protected')
            ->assertOk()
            ->assertJson(['company_id' => $companyB->id]);

        $this->assertSame($companyB->id, Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_middleware_verifies_explicit_route_company_membership_without_falling_back(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $companyA = Company::create(['name' => 'Member Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Unauthorized Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->getJson("/_test/companies/{$companyA->id}/summary")
            ->assertOk()
            ->assertJson(['company_id' => $companyA->id]);

        $this->getJson("/_test/companies/{$companyB->id}/summary")
            ->assertForbidden();

        $this->assertSame($companyA->id, Session::get(CompanyContextService::SESSION_KEY));
    }
}
