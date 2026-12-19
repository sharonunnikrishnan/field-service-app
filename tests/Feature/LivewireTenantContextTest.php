<?php

namespace Tests\Feature;

use App\Concerns\InteractsWithCompanyContext;
use App\Livewire\CompanySwitcher;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireTenantContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_consecutive_livewire_actions_preserve_active_company_and_isolate_roles_across_switches(): void
    {
        $user = User::factory()->create();
        $ownerRole = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $technicianRole = Role::create(['name' => 'Technician', 'slug' => 'technician']);

        $companyA = Company::create(['name' => 'Tenant Alpha', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Tenant Beta', 'status' => 'active']);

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

        $probeComponent = new class extends Component
        {
            use InteractsWithCompanyContext;

            public int $capturedCompanyId = 0;

            public string $capturedRole = '';

            public function captureContext(): void
            {
                $this->capturedCompanyId = $this->currentCompanyId();
                $this->capturedRole = $this->currentRole()?->slug ?? '';
            }

            public function render(): string
            {
                return sprintf('<div>%d:%s</div>', $this->currentCompanyId(), $this->currentRole()?->slug ?? 'none');
            }
        };

        $this->actingAs($user);

        Livewire::test($probeComponent::class)
            ->call('captureContext')
            ->assertSet('capturedCompanyId', $companyA->id)
            ->assertSet('capturedRole', 'owner');

        Livewire::test(CompanySwitcher::class)
            ->call('switchCompany', $companyB->id)
            ->assertRedirect(route('dashboard', absolute: false));

        Livewire::test($probeComponent::class)
            ->call('captureContext')
            ->assertSet('capturedCompanyId', $companyB->id)
            ->assertSet('capturedRole', 'technician');
    }

    public function test_livewire_update_endpoint_persists_context_when_switching_on_tenant_route(): void
    {
        $user = User::factory()->create();
        $ownerRole = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $staffRole = Role::create(['name' => 'Staff', 'slug' => 'staff']);

        $companyA = Company::create(['name' => 'HTTP Tenant A', 'status' => 'active']);
        $companyB = Company::create(['name' => 'HTTP Tenant B', 'status' => 'active']);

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

        $dashboardResponse = $this->get(route('dashboard'))->assertOk();
        $snapshot = $this->extractSnapshotFromHtml($dashboardResponse->getContent(), 'company-switcher');

        $updateResponse = $this->withHeaders(['X-Livewire' => 'true'])
            ->postJson(route('default-livewire.update'), [
                '_token' => Session::token(),
                'components' => [
                    [
                        'snapshot' => $snapshot,
                        'updates' => [],
                        'calls' => [
                            ['path' => '', 'method' => 'switchCompany', 'params' => [$companyB->id]],
                        ],
                    ],
                ],
            ]);

        $updateResponse->assertOk();
        $this->assertSame($companyB->id, Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_livewire_update_endpoint_replays_company_context_middleware_when_membership_is_revoked(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Revoked Livewire Co', 'status' => 'active']);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $dashboardResponse = $this->get(route('dashboard'))->assertOk();
        $snapshot = $this->extractSnapshotFromHtml($dashboardResponse->getContent(), 'company-switcher');

        // Revoke membership between initial GET render and subsequent POST /livewire/update action.
        $membership->update(['status' => 'inactive']);

        $response = $this->withHeaders(['X-Livewire' => 'true'])
            ->postJson(route('default-livewire.update'), [
                '_token' => Session::token(),
                'components' => [
                    [
                        'snapshot' => $snapshot,
                        'updates' => [],
                        'calls' => [
                            ['path' => '', 'method' => '$refresh', 'params' => []],
                        ],
                    ],
                ],
            ]);

        $response->assertForbidden()
            ->assertJson(['message' => 'An active company is required.']);

        $this->assertNull(Session::get(CompanyContextService::SESSION_KEY));
    }

    public function test_livewire_update_endpoint_blocks_deactivated_user_mid_session(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Owner', 'slug' => 'owner']);
        $company = Company::create(['name' => 'Suspended Livewire User Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $dashboardResponse = $this->get(route('dashboard'))->assertOk();
        $snapshot = $this->extractSnapshotFromHtml($dashboardResponse->getContent(), 'company-switcher');

        // Deactivate user between page load and Livewire action request.
        $user->update(['status' => 'inactive']);

        $response = $this->withHeaders(['X-Livewire' => 'true'])
            ->postJson(route('default-livewire.update'), [
                '_token' => Session::token(),
                'components' => [
                    [
                        'snapshot' => $snapshot,
                        'updates' => [],
                        'calls' => [
                            ['path' => '', 'method' => '$refresh', 'params' => []],
                        ],
                    ],
                ],
            ]);

        $response->assertForbidden()
            ->assertJson(['message' => 'Your account is not active.']);

        $this->assertNull(Session::get(CompanyContextService::SESSION_KEY));
    }

    protected function extractSnapshotFromHtml(string $html, string $componentName): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

        foreach ($matches[1] as $encodedSnapshot) {
            $decoded = htmlspecialchars_decode($encodedSnapshot, ENT_QUOTES);
            $payload = json_decode($decoded, true);

            if (is_array($payload) && ($payload['memo']['name'] ?? null) === $componentName) {
                return $decoded;
            }
        }

        $this->fail("Unable to find Livewire snapshot for component [{$componentName}].");
    }
}
