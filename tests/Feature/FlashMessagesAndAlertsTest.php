<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class FlashMessagesAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_alert_component_renders_variants_dismissible_controls_and_actions(): void
    {
        $infoHtml = Blade::render(<<<'BLADE'
            <x-alert
                variant="info"
                title="Maintenance Window"
                message="Scheduled database backup tonight."
                dismissible
            >
                <x-slot:actions>
                    <flux:button size="sm" variant="subtle">Details</flux:button>
                </x-slot:actions>
            </x-alert>
        BLADE);

        $this->assertStringContainsString('data-test="alert-banner"', $infoHtml);
        $this->assertStringContainsString('data-variant="info"', $infoHtml);
        $this->assertStringContainsString('role="status"', $infoHtml);
        $this->assertStringContainsString('Maintenance Window', $infoHtml);
        $this->assertStringContainsString('Scheduled database backup tonight.', $infoHtml);
        $this->assertStringContainsString('data-test="alert-dismiss"', $infoHtml);
        $this->assertStringContainsString('Details', $infoHtml);

        $dangerHtml = Blade::render(<<<'BLADE'
            <x-alert variant="danger" title="Overdue Balance">
                Payment is 30 days overdue.
            </x-alert>
        BLADE);

        $this->assertStringContainsString('data-variant="danger"', $dangerHtml);
        $this->assertStringContainsString('role="alert"', $dangerHtml);
        $this->assertStringContainsString('Payment is 30 days overdue.', $dangerHtml);
        $this->assertStringNotContainsString('data-test="alert-dismiss"', $dangerHtml);
    }

    public function test_app_layout_renders_session_flash_banners_and_dashboard_uses_reusable_warning_alert(): void
    {
        $this->seed(PermissionSeeder::class);

        $noCompanyUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($noCompanyUser);

        // Defensive no-company onboarding banner in dashboard.blade.php uses <x-alert variant="warning">.
        $dashboardFallbackHtml = view('dashboard')->render();
        $this->assertStringContainsString('data-test="no-company-onboarding-banner"', $dashboardFallbackHtml);
        $this->assertStringContainsString('data-variant="warning"', $dashboardFallbackHtml);
        $this->assertStringContainsString('No Active Company Selected', $dashboardFallbackHtml);

        $this->get(route('company.onboarding'))
            ->assertOk()
            ->assertDontSee('data-test="flash-messages"', false);

        // Session flash banners appear cleanly inside layouts::app for HTTP redirects.
        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Alert Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->withSession([
                'success' => 'Invoice exported successfully.',
                'error' => 'Mail server delivery delayed.',
            ])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-test="flash-messages"', false)
            ->assertSee('data-test="flash-success"', false)
            ->assertSee('Invoice exported successfully.')
            ->assertSee('data-test="flash-error"', false)
            ->assertSee('Mail server delivery delayed.');
    }
}
