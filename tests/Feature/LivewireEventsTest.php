<?php

namespace Tests\Feature;

use App\Concerns\DispatchesTenantEvents;
use App\Enums\CompanyRole;
use App\Livewire\CompanySwitcher;
use App\Livewire\LivewireEvents;
use App\Livewire\Roles\FormModal;
use App\Livewire\Roles\Index as RolesIndex;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_livewire_events_catalog_normalizes_module_event_names_consistently(): void
    {
        $this->assertSame('company-switched', LivewireEvents::COMPANY_SWITCHED);
        $this->assertSame('open-role-modal', LivewireEvents::ROLE_MODAL_OPEN);
        $this->assertSame('open-role-permissions-modal', LivewireEvents::ROLE_PERMISSIONS_MODAL_OPEN);
        $this->assertSame('refresh-role-listing', LivewireEvents::ROLE_LISTING_REFRESH);
        $this->assertSame('refresh-membership-listing', LivewireEvents::MEMBERSHIP_LISTING_REFRESH);

        $this->assertSame('open-work-order-modal', LivewireEvents::openModal('WorkOrder'));
        $this->assertSame('refresh-work-order-listing', LivewireEvents::refreshListing('WorkOrder'));
        $this->assertSame('work-order-saved', LivewireEvents::recordSaved('WorkOrder'));
        $this->assertSame('work-order-deleted', LivewireEvents::recordDeleted('WorkOrder'));
        $this->assertSame('delete-work-order', LivewireEvents::confirmDelete('WorkOrder'));

        $this->expectException(InvalidArgumentException::class);
        LivewireEvents::openModal('   ');
    }

    public function test_dispatches_tenant_events_trait_emits_canonical_modal_saved_deleted_and_switch_events(): void
    {
        $component = new class extends Component
        {
            use DispatchesTenantEvents;

            public function emitAll(): void
            {
                $this->dispatchOpenModal('customer', ['customerId' => 7]);
                $this->dispatchRecordSaved('customer', 7, 12);
                $this->dispatchRecordDeleted('customer', 7, 12);
                $this->dispatchCompanySwitched(12);
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        Livewire::test($component::class)
            ->call('emitAll')
            ->assertDispatched('open-customer-modal', customerId: 7)
            ->assertDispatched('customer-saved', id: 7, companyId: 12)
            ->assertDispatched('refresh-customer-listing')
            ->assertDispatched('customer-deleted', id: 7, companyId: 12)
            ->assertDispatched(LivewireEvents::COMPANY_SWITCHED, companyId: 12);
    }

    public function test_roles_and_company_switcher_emit_standardized_lifecycle_events(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $companyA = Company::create(['name' => 'Events Co A', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Events Co B', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Role creation via FormModal dispatches role-saved + refresh-role-listing.
        Livewire::test(FormModal::class)
            ->call('openModal')
            ->set('name', 'Estimator')
            ->set('slug', 'estimator')
            ->call('saveRole')
            ->assertHasNoErrors()
            ->assertDispatched('role-saved')
            ->assertDispatched(LivewireEvents::ROLE_LISTING_REFRESH);

        $createdRole = Role::query()->where('slug', 'estimator')->firstOrFail();

        // Role deletion via Roles\Index dispatches role-deleted + refresh-role-listing.
        Livewire::test(RolesIndex::class)
            ->call('confirmDelete', $createdRole->id)
            ->call('deleteRole')
            ->assertDispatched('role-deleted', id: $createdRole->id)
            ->assertDispatched(LivewireEvents::ROLE_LISTING_REFRESH);

        // CompanySwitcher dispatches company-switched with target companyId.
        Livewire::test(CompanySwitcher::class)
            ->call('switchCompany', $companyB->id)
            ->assertDispatched(LivewireEvents::COMPANY_SWITCHED, companyId: $companyB->id);
    }
}
