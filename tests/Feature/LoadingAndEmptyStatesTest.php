<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Livewire\Roles\Index as RolesIndex;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class LoadingAndEmptyStatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_state_loading_indicator_and_loading_overlay_render_cleanly(): void
    {
        $emptyHtml = Blade::render(<<<'BLADE'
            <x-empty-state
                icon="clipboard-document-list"
                title="No Work Orders Yet"
                description="Create a work order to schedule your technicians."
            >
                <flux:button variant="primary" size="sm">New Work Order</flux:button>
            </x-empty-state>
        BLADE);

        $this->assertStringContainsString('data-test="empty-state"', $emptyHtml);
        $this->assertStringContainsString('data-test="empty-state-icon"', $emptyHtml);
        $this->assertStringContainsString('No Work Orders Yet', $emptyHtml);
        $this->assertStringContainsString('Create a work order to schedule your technicians.', $emptyHtml);
        $this->assertStringContainsString('data-test="empty-state-actions"', $emptyHtml);
        $this->assertStringContainsString('New Work Order', $emptyHtml);

        $indicatorHtml = Blade::render('<x-loading-indicator target="search, perPage" label="Searching..." />');
        $this->assertStringContainsString('data-test="loading-indicator"', $indicatorHtml);
        $this->assertStringContainsString('wire:loading.flex', $indicatorHtml);
        $this->assertStringContainsString('wire:target="search, perPage"', $indicatorHtml);
        $this->assertStringContainsString('Searching...', $indicatorHtml);

        $overlayHtml = Blade::render('<x-loading-overlay target="search, status" label="Refreshing table..." />');
        $this->assertStringContainsString('data-test="loading-overlay"', $overlayHtml);
        $this->assertStringContainsString('wire:loading.delay.flex', $overlayHtml);
        $this->assertStringContainsString('wire:target="search, status"', $overlayHtml);
        $this->assertStringContainsString('Refreshing table...', $overlayHtml);
    }

    public function test_roles_and_memberships_render_loading_overlays_indicators_and_contextual_empty_states(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Loading Empty Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        Livewire::test(RolesIndex::class)
            ->assertSeeHtml('data-test="loading-indicator"')
            ->assertSeeHtml('data-test="loading-overlay"')
            ->assertDontSeeHtml('data-test="empty-state"')
            ->set('search', 'NoSuchRoleMatchesThisQuery')
            ->assertSeeHtml('data-test="empty-state"')
            ->assertSee('No roles found matching your criteria.')
            ->assertSee('Try clearing or adjusting your search query.')
            ->assertSee('Clear search')
            ->call('resetFilters')
            ->assertDontSeeHtml('data-test="empty-state"')
            ->assertSee('Owner');

        Livewire::test(MembershipsIndex::class)
            ->assertSeeHtml('data-test="loading-indicator"')
            ->assertSeeHtml('data-test="loading-overlay"')
            ->set('search', 'nonexistent.user@example.test')
            ->assertSeeHtml('data-test="empty-state"')
            ->assertSee('No company members found matching your search.')
            ->assertSee('Clear search')
            ->call('resetFilters')
            ->assertDontSeeHtml('data-test="empty-state"')
            ->assertSee($owner->email);
    }
}
