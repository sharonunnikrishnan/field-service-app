<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use App\Services\NavigationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SidebarNavigationConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_replaces_starter_external_links_with_workspace_settings_and_dynamic_home_route(): void
    {
        $this->seed(PermissionSeeder::class);

        $noCompanyUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($noCompanyUser);

        $this->assertSame(route('company.onboarding'), app(NavigationService::class)->homeRoute());

        $this->get(route('company.onboarding'))
            ->assertOk()
            ->assertDontSee('livewire-starter-kit')
            ->assertDontSee('laravel.com/docs/starter-kits')
            ->assertSee('data-test="nav-settings"', false);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Sidebar Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);
        app(CompanyContextService::class)->clear();

        $this->assertSame(route('dashboard'), app(NavigationService::class)->homeRoute());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('livewire-starter-kit')
            ->assertDontSee('laravel.com/docs/starter-kits')
            ->assertSee('data-test="nav-dashboard"', false)
            ->assertSee('data-test="nav-settings"', false);
    }

    public function test_declarative_module_navigation_groups_filter_cleanly_by_route_and_role_permissions(): void
    {
        $this->seed(PermissionSeeder::class);

        // Register representative module routes in-memory for this test request lifecycle.
        Route::get('/_test/work-orders', static fn (): string => 'ok')->name('work-orders.index');
        Route::get('/_test/customers', static fn (): string => 'ok')->name('customers.index');
        Route::get('/_test/invoices', static fn (): string => 'ok')->name('invoices.index');
        Route::get('/_test/expenses', static fn (): string => 'ok')->name('expenses.index');
        Route::get('/_test/reports', static fn (): string => 'ok')->name('reports.index');
        Route::getRoutes()->refreshNameLookups();

        $owner = User::factory()->create(['status' => 'active']);
        $technician = User::factory()->create(['status' => 'active']);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $techRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $company = Company::create(['name' => 'Ops Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $technician->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        // Owner sees every registered Facility Management group.
        $this->actingAs($owner);
        app(CompanyContextService::class)->clear();

        $ownerHeadings = collect(app(NavigationService::class)->groups())->pluck('heading')->all();
        $this->assertSame(
            ['Platform', 'Operations', 'Customers & Catalog', 'Billing & Purchasing', 'Reports', 'Access & Workspace'],
            $ownerHeadings,
        );

        // Technician sees Operations & Reports (has work_orders.view), but NOT Customers, Billing, or Access.
        $this->actingAs($technician);
        app(CompanyContextService::class)->clear();

        $techGroups = collect(app(NavigationService::class)->groups());
        $this->assertSame(['Platform', 'Operations', 'Reports'], $techGroups->pluck('heading')->all());
        $this->assertSame(
            ['nav-work-orders'],
            collect($techGroups->firstWhere('heading', 'Operations')['items'] ?? [])->pluck('test_id')->all(),
        );
    }
}
