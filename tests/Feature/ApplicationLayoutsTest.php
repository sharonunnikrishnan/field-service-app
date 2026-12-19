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

class ApplicationLayoutsTest extends TestCase
{
    use RefreshDatabase;

    public function test_livewire_defaults_to_layouts_app_and_renders_standardized_main_container(): void
    {
        $this->assertSame('layouts::app', config('livewire.component_layout'));

        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Layout Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Tenant pages render inside app-main-container with persistent toast wrapper.
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-test="app-main-container"', false)
            ->assertSee('max-w-7xl', false);

        $this->get(route('roles.index'))
            ->assertOk()
            ->assertSee('data-test="app-main-container"', false);

        // App layout supports custom max-width and guest-safe rendering without crashing on null auth().
        auth()->logout();
        $guestRendered = Blade::render('<x-layouts::app title="Workspace Check" max-width="4xl"><p>Body</p></x-layouts::app>');

        $this->assertStringContainsString('data-test="app-main-container"', $guestRendered);
        $this->assertStringContainsString('max-w-4xl', $guestRendered);
        $this->assertStringContainsString('Workspace Check - '.config('app.name', 'Laravel'), $guestRendered);
    }

    public function test_print_and_auth_layouts_render_cleanly_without_workspace_sidebar_chrome(): void
    {
        $printHtml = Blade::render('<x-layouts::print title="Invoice #INV-100"><p>Invoice Body</p></x-layouts::print>');

        $this->assertStringContainsString('data-test="print-layout-container"', $printHtml);
        $this->assertStringContainsString('Invoice Body', $printHtml);
        $this->assertStringContainsString('Invoice #INV-100 - '.config('app.name', 'Laravel'), $printHtml);
        $this->assertStringNotContainsString('data-flux-sidebar', $printHtml);

        $authHtml = Blade::render('<x-layouts::auth title="Sign In"><form>Login Form</form></x-layouts::auth>');

        $this->assertStringContainsString('Login Form', $authHtml);
        $this->assertStringContainsString('Sign In - '.config('app.name', 'Laravel'), $authHtml);
    }
}
