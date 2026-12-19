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

class ReusablePageHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_header_component_renders_title_description_back_link_badge_actions_and_separator(): void
    {
        $minimalHtml = Blade::render('<x-page-header title="Work Orders" />');

        $this->assertStringContainsString('data-test="page-header"', $minimalHtml);
        $this->assertStringContainsString('Work Orders', $minimalHtml);
        $this->assertStringNotContainsString('data-test="page-header-back"', $minimalHtml);
        $this->assertStringNotContainsString('data-test="page-header-badge"', $minimalHtml);
        $this->assertStringNotContainsString('data-test="page-header-actions"', $minimalHtml);
        $this->assertStringNotContainsString('data-test="page-header-description"', $minimalHtml);

        $fullHtml = Blade::render(<<<'BLADE'
            <x-page-header
                title="Invoice #INV-2026-001"
                description="Review line items and payment allocation."
                back-href="/invoices"
                back-label="Back to Invoices"
                separator
            >
                <x-slot:badge>
                    <flux:badge color="emerald">Paid</flux:badge>
                </x-slot:badge>

                <x-slot:actions>
                    <flux:button variant="primary">Record Payment</flux:button>
                </x-slot:actions>
            </x-page-header>
        BLADE);

        $this->assertStringContainsString('data-test="page-header-back"', $fullHtml);
        $this->assertStringContainsString('Back to Invoices', $fullHtml);
        $this->assertStringContainsString('Invoice #INV-2026-001', $fullHtml);
        $this->assertStringContainsString('data-test="page-header-badge"', $fullHtml);
        $this->assertStringContainsString('Paid', $fullHtml);
        $this->assertStringContainsString('Review line items and payment allocation.', $fullHtml);
        $this->assertStringContainsString('data-test="page-header-actions"', $fullHtml);
        $this->assertStringContainsString('Record Payment', $fullHtml);
        $this->assertStringContainsString('data-flux-separator', $fullHtml);
    }

    public function test_roles_memberships_and_onboarding_pages_use_standardized_page_header(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Header Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        $this->get(route('roles.index'))
            ->assertOk()
            ->assertSee('data-test="page-header"', false)
            ->assertSee('data-test="page-header-actions"', false)
            ->assertSee('data-test="create-role-button"', false);

        $this->get(route('members.index'))
            ->assertOk()
            ->assertSee('data-test="page-header"', false)
            ->assertSee('Team Role Assignments')
            ->assertSee('Header Facilities');

        $this->get(route('company.onboarding'))
            ->assertOk()
            ->assertSee('data-test="page-header"', false)
            ->assertSee('Create Another Company');
    }
}
