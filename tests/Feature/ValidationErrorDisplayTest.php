<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Livewire\Onboarding\CreateCompany;
use App\Livewire\Roles\FormModal;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class ValidationErrorDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_summary_component_renders_when_errors_exist_and_hides_when_empty(): void
    {
        View::share('errors', new ViewErrorBag);
        $emptyHtml = Blade::render('<x-validation-summary />');

        $this->assertStringNotContainsString('data-test="validation-summary"', $emptyHtml);

        $populatedErrors = (new ViewErrorBag)->put('default', new MessageBag([
            'name' => ['The name field is required.', 'The name field is required.'],
            'email' => ['Please enter a valid email address.'],
        ]));

        View::share('errors', $populatedErrors);

        $fullHtml = Blade::render('<x-validation-summary />');

        $this->assertStringContainsString('data-test="validation-summary"', $fullHtml);
        $this->assertStringContainsString('role="alert"', $fullHtml);
        $this->assertSame(1, substr_count($fullHtml, 'The name field is required.'));
        $this->assertStringContainsString('Please enter a valid email address.', $fullHtml);

        $filteredHtml = Blade::render('<x-validation-summary :fields="[\'name\']" />');

        $this->assertStringContainsString('The name field is required.', $filteredHtml);
        $this->assertStringNotContainsString('Please enter a valid email address.', $filteredHtml);
    }

    public function test_livewire_forms_and_non_flux_controls_render_standardized_validation_errors(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Error Display Co', 'status' => 'active']);

        $membership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Onboarding form renders top validation summary + inline field errors.
        Livewire::test(CreateCompany::class)
            ->set('name', '')
            ->set('email', 'invalid-email')
            ->call('createCompany')
            ->assertHasErrors(['name', 'email'])
            ->assertSeeHtml('data-test="validation-summary"')
            ->assertSee('The company name field is required.')
            ->assertSee('Please enter a valid company email address.');

        // Role modal renders summary and clears summary when reopened cleanly.
        Livewire::test(FormModal::class)
            ->call('openModal')
            ->set('name', '')
            ->set('slug', CompanyRole::Owner->value)
            ->call('saveRole')
            ->assertHasErrors(['name', 'slug'])
            ->assertSeeHtml('data-test="validation-summary"')
            ->assertSee('The role name field is required.')
            ->assertSee('This role slug is already in use.')
            ->call('openModal')
            ->assertDontSeeHtml('data-test="validation-summary"');

        // Memberships raw <select> now displays inline Flux error + red border state.
        Livewire::test(MembershipsIndex::class)
            ->set("selectedRoles.{$membership->id}", 999999)
            ->call('assignRole', $membership->id)
            ->assertHasErrors(["selectedRoles.{$membership->id}"])
            ->assertSeeHtml('data-flux-error')
            ->assertSeeHtml('border-red-500')
            ->assertSee('The selected role could not be found in this workspace.');
    }
}
