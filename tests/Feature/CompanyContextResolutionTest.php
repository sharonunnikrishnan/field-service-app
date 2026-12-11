<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class CompanyContextResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_users_resolve_to_null(): void
    {
        $context = app(CompanyContextService::class);

        $this->assertNull($context->resolve());

        $inactiveUser = User::factory()->inactive()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Test Co', 'status' => 'active']);
        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $inactiveUser->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($inactiveUser);

        $this->assertNull($context->resolve());
        $this->assertNull(Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_user_without_active_company_resolves_to_null(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $context = app(CompanyContextService::class);

        $this->assertNull($context->resolve());
        $this->assertNull(Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_single_company_user_auto_resolves_and_persists_session(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Acme FM', 'status' => 'active']);
        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $context = app(CompanyContextService::class);
        $resolved = $context->resolve();

        $this->assertNotNull($resolved);
        $this->assertTrue($resolved->is($membership));
        $this->assertTrue($resolved->company->is($company));
        $this->assertTrue($resolved->role->is($role));
        $this->assertSame($company->id, Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_valid_session_company_takes_precedence_and_stale_session_is_forgotten(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $firstCompany = Company::create(['name' => 'First Co', 'status' => 'active']);
        $secondCompany = Company::create(['name' => 'Second Co', 'status' => 'active']);
        $suspendedCompany = Company::create(['name' => 'Suspended Co', 'status' => 'inactive']);

        CompanyMembership::create([
            'company_id' => $firstCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);
        $secondMembership = CompanyMembership::create([
            'company_id' => $secondCompany->id,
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

        $this->actingAs($user);

        // 1. Valid session company is respected
        Session::put(CompanyContextService::SESSION_KEY, $secondCompany->id);
        $context = app(CompanyContextService::class);
        $resolved = $context->resolve();

        $this->assertNotNull($resolved);
        $this->assertTrue($resolved->is($secondMembership));

        // 2. Suspended company in session is cleared & falls back deterministically to first active company
        $context->clear();
        Session::put(CompanyContextService::SESSION_KEY, $suspendedCompany->id);
        $fallback = $context->resolve();

        $this->assertNotNull($fallback);
        $this->assertSame($firstCompany->id, $fallback->company_id);
        $this->assertSame($firstCompany->id, Session::get(CompanyContextService::SESSION_KEY));

        // 3. Deactivated membership in session is cleared & falls back
        $secondMembership->update(['status' => 'inactive']);
        $context->clear();
        Session::put(CompanyContextService::SESSION_KEY, $secondCompany->id);
        $afterDeactivation = $context->resolve();

        $this->assertNotNull($afterDeactivation);
        $this->assertSame($firstCompany->id, $afterDeactivation->company_id);
    }

    public function test_company_context_is_memoized_within_request_until_cleared(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Manager', 'slug' => 'manager']);
        $company = Company::create(['name' => 'Memo Co', 'status' => 'active']);
        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);
        $context = app(CompanyContextService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $firstCall = $context->resolve();
        $queriesAfterFirstCall = count(DB::getQueryLog());

        $secondCall = $context->resolve();
        $queriesAfterSecondCall = count(DB::getQueryLog());

        $this->assertNotNull($firstCall);
        $this->assertSame($firstCall, $secondCall);
        $this->assertGreaterThan(0, $queriesAfterFirstCall);
        $this->assertSame($queriesAfterFirstCall, $queriesAfterSecondCall);

        $context->clear();
        $context->resolve();
        $this->assertGreaterThan($queriesAfterSecondCall, count(DB::getQueryLog()));
    }
}
