<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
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

class ConfirmationDialogTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmation_dialog_supports_destructive_and_workflow_variants_with_safe_wire_targets(): void
    {
        $dangerHtml = Blade::render(<<<'BLADE'
            <x-modal.confirm
                name="delete-invoice-modal"
                title="Delete Draft Invoice"
                description="This action permanently deletes the draft invoice."
                confirm-action="deleteInvoice(42)"
                confirm-label="Delete Draft"
                confirm-test="confirm-delete-invoice"
            >
                <p class="text-xs text-zinc-500">Invoice #INV-042</p>
            </x-modal.confirm>
        BLADE);

        $this->assertStringContainsString('data-flux-modal', $dangerHtml);
        $this->assertStringContainsString('data-modal="delete-invoice-modal"', $dangerHtml);
        $this->assertStringContainsString('data-test="confirm-dialog"', $dangerHtml);
        $this->assertStringContainsString('bg-rose-50', $dangerHtml);
        $this->assertStringContainsString('data-test="confirm-dialog-details"', $dangerHtml);
        $this->assertStringContainsString('Invoice #INV-042', $dangerHtml);
        $this->assertStringContainsString('wire:click="deleteInvoice(42)"', $dangerHtml);
        $this->assertStringContainsString('wire:target="deleteInvoice"', $dangerHtml);
        $this->assertStringContainsString('wire:loading.attr="disabled"', $dangerHtml);
        $this->assertStringContainsString('data-test="confirm-delete-invoice"', $dangerHtml);

        $workflowHtml = Blade::render(<<<'BLADE'
            <x-modal.confirm
                name="issue-invoice-modal"
                variant="primary"
                title="Issue Invoice"
                description="Lock line items and mark this invoice as sent."
                confirm-action="issueInvoice"
                confirm-label="Issue Now"
            />
        BLADE);

        $this->assertStringContainsString('bg-sky-50', $workflowHtml);
        $this->assertStringContainsString('Issue Now', $workflowHtml);
        $this->assertStringContainsString('data-test="confirm-dialog-submit"', $workflowHtml);
        $this->assertStringNotContainsString('data-test="confirm-dialog-details"', $workflowHtml);
    }

    public function test_roles_index_uses_reusable_confirmation_dialog_for_deleting_custom_roles(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $customRole = Role::create(['name' => 'Temporary Inspector', 'slug' => 'temporary_inspector']);
        $company = Company::create(['name' => 'Confirm Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        Livewire::test(RolesIndex::class)
            ->assertSeeHtml('data-test="confirm-dialog"')
            ->assertSeeHtml('data-modal="delete-role-modal"')
            ->assertSee('Temporary Inspector')
            ->call('confirmDelete', $customRole->id)
            ->assertSet('deleteRoleId', $customRole->id)
            ->call('deleteRole')
            ->assertSet('deleteRoleId', null)
            ->assertDontSee('Temporary Inspector');

        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }
}
