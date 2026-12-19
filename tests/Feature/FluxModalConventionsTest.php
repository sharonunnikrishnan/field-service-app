<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\Roles\FormModal;
use App\Livewire\Roles\ManagePermissionsModal;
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

class FluxModalConventionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_flux_form_modal_renders_standardized_name_size_validation_summary_and_footer(): void
    {
        View::share('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'name' => ['The name field is required.'],
        ])));

        $standardHtml = Blade::render(<<<'BLADE'
            <x-modal.form
                name="customer-modal"
                size="2xl"
                submit="saveCustomer"
                title="Create Customer"
                description="Add a client workspace record."
                submit-label="Save Customer"
                submit-test="save-customer-btn"
            >
                <flux:input wire:model="name" label="Customer Name" />
            </x-modal.form>
        BLADE);

        $this->assertStringContainsString('data-flux-modal', $standardHtml);
        $this->assertStringContainsString('data-modal="customer-modal"', $standardHtml);
        $this->assertStringContainsString('data-test="flux-form-modal"', $standardHtml);
        $this->assertStringContainsString('max-w-2xl', $standardHtml);
        $this->assertStringContainsString('Create Customer', $standardHtml);
        $this->assertStringContainsString('Add a client workspace record.', $standardHtml);
        $this->assertStringContainsString('wire:submit="saveCustomer"', $standardHtml);
        $this->assertStringContainsString('data-test="validation-summary"', $standardHtml);
        $this->assertStringContainsString('wire:loading.attr="disabled"', $standardHtml);
        $this->assertStringContainsString('data-test="save-customer-btn"', $standardHtml);

        $readOnlyHtml = Blade::render(<<<'BLADE'
            <x-modal.form
                name="readonly-modal"
                size="md"
                title="View Notice"
                :show-submit="false"
                cancel-label="Done"
            >
                <p>Informational body</p>
            </x-modal.form>
        BLADE);

        $this->assertStringContainsString('max-w-md', $readOnlyHtml);
        $this->assertStringContainsString('Done', $readOnlyHtml);
        $this->assertStringNotContainsString('data-test="form-submit"', $readOnlyHtml);
    }

    public function test_role_and_permissions_modals_adopt_standardized_flux_modal_wrapper(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Modal Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        Livewire::test(FormModal::class)
            ->call('openModal')
            ->assertSeeHtml('data-test="flux-form-modal"')
            ->assertSeeHtml('data-modal="role-modal"')
            ->assertSeeHtml('max-w-lg')
            ->assertSeeHtml('data-test="save-role-button"')
            ->set('name', '')
            ->call('saveRole')
            ->assertHasErrors(['name'])
            ->assertSeeHtml('data-test="validation-summary"');

        Livewire::test(ManagePermissionsModal::class)
            ->call('openModal', $ownerRole->id)
            ->assertSeeHtml('data-modal="role-permissions-modal"')
            ->assertSeeHtml('max-w-3xl')
            ->assertSee('Close')
            ->assertDontSeeHtml('data-test="save-role-permissions-button"');
    }
}
