<?php

namespace Tests\Feature;

use App\Livewire\CompanySwitcher;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use Tests\TestCase;

class UnauthorizedCompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'verified', 'company.context'])
            ->get('/_test/unauthorized-check/{company}', fn () => response()->json(['ok' => true]));
    }

    public function test_unauthorized_route_company_renders_clean_403_page_and_json_with_warning_log(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $memberCompany = Company::create(['name' => 'Member Co', 'status' => 'active']);
        $foreignCompany = Company::create(['name' => 'Foreign Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $memberCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->get("/_test/unauthorized-check/{$foreignCompany->id}")
            ->assertForbidden()
            ->assertSee('Company Access Restricted')
            ->assertSee('You do not have access to the requested company.');

        $this->getJson("/_test/unauthorized-check/{$foreignCompany->id}")
            ->assertForbidden()
            ->assertJson([
                'message' => 'You do not have access to the requested company.',
            ]);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => str_contains($message, 'route_company_denied'))
            ->twice();
    }

    public function test_tampered_company_id_query_or_payload_parameter_is_blocked(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $memberCompany = Company::create(['name' => 'Authorized Co', 'status' => 'active']);
        $foreignCompany = Company::create(['name' => 'Foreign Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $memberCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $this->get(route('dashboard', ['company_id' => $foreignCompany->id]))
            ->assertForbidden()
            ->assertSee('Company Access Restricted');

        $this->getJson(route('dashboard', ['company_id' => 'invalid']))
            ->assertForbidden()
            ->assertJson([
                'message' => 'You do not have access to the requested company.',
            ]);

        $this->get(route('dashboard', ['company_id' => $memberCompany->id]))
            ->assertOk();

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => str_contains($message, 'submitted_company_id_mismatch'))
            ->twice();
    }

    public function test_inactive_user_company_access_evicts_session_logs_warning_and_returns_403(): void
    {
        Log::spy();

        $user = User::factory()->inactive()->create();
        Session::put(CompanyContextService::SESSION_KEY, 42);

        $this->actingAs($user)
            ->getJson(route('dashboard'))
            ->assertForbidden()
            ->assertJson([
                'message' => 'Your account is not active.',
            ]);

        $this->assertNull(Session::get(CompanyContextService::SESSION_KEY));

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => str_contains($message, 'inactive_user'))
            ->once();
    }

    public function test_livewire_company_switcher_logs_warning_and_returns_403_on_unauthorized_switch(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $memberCompany = Company::create(['name' => 'Member Co', 'status' => 'active']);
        $foreignCompany = Company::create(['name' => 'Foreign Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $memberCompany->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        Livewire::test(CompanySwitcher::class)
            ->call('switchCompany', $foreignCompany->id)
            ->assertForbidden();

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => str_contains($message, 'livewire_switch_denied'))
            ->once();
    }
}
