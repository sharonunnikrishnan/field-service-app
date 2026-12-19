<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Livewire\Roles\ManagePermissionsModal;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Permission;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceiving;
use App\Models\PurchaseReceivingItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Role;
use App\Models\User;
use App\Models\VendorInvoice;
use App\Models\WorkOrder;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class SecureDeleteAndUpdatePoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_permission_policies_block_unsafe_delete_and_owner_restriction(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $rolesManage = Permission::query()->where('slug', SystemPermission::RolesManage->value)->firstOrFail();
        $company = Company::create(['name' => 'RBAC Invariants Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // System role cannot be deleted; Owner permissions cannot be restricted
        $this->assertFalse(Gate::allows('delete', $technicianRole));
        $this->assertFalse(Gate::allows('managePermissions', $ownerRole));
        $this->assertTrue(Gate::allows('view', $ownerRole));
        $this->assertTrue(Gate::allows('managePermissions', $technicianRole));

        // Read-only modal preview loads Owner, while saving Owner permissions fails with 403
        Livewire::test(ManagePermissionsModal::class)
            ->call('openModal', $ownerRole->id)
            ->assertSet('isOwnerRole', true)
            ->call('savePermissions')
            ->assertForbidden();

        // Assigned custom role cannot be deleted; unassigned custom role CAN be deleted
        $customRole = Role::create(['name' => 'Inspector', 'slug' => 'inspector']);
        $this->assertTrue(Gate::allows('delete', $customRole));

        $otherMember = User::factory()->create();
        $customMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $otherMember->id,
            'role_id' => $customRole->id,
            'status' => 'active',
        ]);
        $this->assertFalse(Gate::allows('delete', $customRole));

        $customMembership->delete();
        $this->assertTrue(Gate::allows('delete', $customRole));

        // System or assigned permissions cannot be deleted
        $this->assertFalse(Gate::allows('delete', $rolesManage));

        $customPermission = Permission::create(['name' => 'Export Audit', 'slug' => 'audit.export']);
        $this->assertTrue(Gate::allows('delete', $customPermission));
        $customRole->permissions()->sync([$customPermission->id]);
        $this->assertFalse(Gate::allows('delete', $customPermission));
    }

    public function test_membership_policy_prevents_self_delete_admin_on_owner_and_last_owner_delete(): void
    {
        $this->seed(PermissionSeeder::class);

        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();
        $admin = User::factory()->create();

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $adminRole = Role::query()->where('slug', CompanyRole::Admin->value)->firstOrFail();
        $company = Company::create(['name' => 'Membership Guards Co', 'status' => 'active']);

        $firstOwnerMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $firstOwner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $adminMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $admin->id,
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);

        // Admin cannot modify or delete an Owner membership, nor delete self
        $this->actingAs($admin);
        $this->assertFalse(Gate::allows('assignRole', $firstOwnerMembership));
        $this->assertFalse(Gate::allows('delete', $firstOwnerMembership));
        $this->assertFalse(Gate::allows('delete', $adminMembership));

        // Sole Owner cannot delete self; even Admin can be deleted by Owner
        $this->actingAs($firstOwner);
        app(CompanyContextService::class)->clear();
        $this->assertFalse(Gate::allows('delete', $firstOwnerMembership));
        $this->assertTrue(Gate::allows('delete', $adminMembership));

        // With 2 active Owners, firstOwner CAN delete secondOwner (but still never self)
        $secondOwnerMembership = CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $secondOwner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $this->assertTrue(Gate::allows('delete', $secondOwnerMembership));
        $this->assertFalse(Gate::allows('delete', $firstOwnerMembership));
    }

    public function test_immutable_inventory_ledger_and_finalized_document_states_block_unsafe_updates_and_deletes(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Financial Lifecycle Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Append-only InventoryTransaction blocks update and delete
        $ledgerEntry = (new InventoryTransaction(['company_id' => $company->id]))
            ->setRelation('inventoryItem', new InventoryItem(['company_id' => $company->id]));
        $this->assertTrue(Gate::allows('view', $ledgerEntry));
        $this->assertFalse(Gate::allows('update', $ledgerEntry));
        $this->assertFalse(Gate::allows('delete', $ledgerEntry));

        // Quotation & QuotationItem
        $draftQuote = new Quotation(['company_id' => $company->id, 'status' => 'draft']);
        $acceptedQuote = new Quotation(['company_id' => $company->id, 'status' => 'accepted']);
        $this->assertTrue(Gate::allows('update', $draftQuote));
        $this->assertTrue(Gate::allows('delete', $draftQuote));
        $this->assertFalse(Gate::allows('update', $acceptedQuote));
        $this->assertFalse(Gate::allows('delete', $acceptedQuote));
        $this->assertFalse(Gate::allows('update', (new QuotationItem)->setRelation('quotation', $acceptedQuote)));

        // Invoice & InvoiceItem
        $draftInvoice = new Invoice(['company_id' => $company->id, 'status' => 'draft']);
        $partialInvoice = new Invoice(['company_id' => $company->id, 'status' => 'partially_paid']);
        $paidInvoice = new Invoice(['company_id' => $company->id, 'status' => 'paid']);
        $this->assertTrue(Gate::allows('delete', $draftInvoice));
        $this->assertTrue(Gate::allows('update', $partialInvoice));
        $this->assertFalse(Gate::allows('delete', $partialInvoice));
        $this->assertFalse(Gate::allows('update', $paidInvoice));
        $this->assertFalse(Gate::allows('delete', (new InvoiceItem)->setRelation('invoice', $paidInvoice)));

        // PurchaseOrder, PurchaseOrderItem, PurchaseReceiving & PurchaseReceivingItem
        $draftPo = new PurchaseOrder(['company_id' => $company->id, 'status' => 'draft']);
        $receivedPo = new PurchaseOrder(['company_id' => $company->id, 'status' => 'received']);
        $this->assertTrue(Gate::allows('delete', $draftPo));
        $this->assertFalse(Gate::allows('update', $receivedPo));
        $this->assertFalse(Gate::allows('delete', (new PurchaseOrderItem)->setRelation('purchaseOrder', $receivedPo)));

        $receiving = new PurchaseReceiving(['company_id' => $company->id, 'status' => 'received']);
        $this->assertFalse(Gate::allows('delete', $receiving));
        $this->assertFalse(Gate::allows('delete', (new PurchaseReceivingItem)->setRelation('purchaseReceiving', $receiving)));

        // VendorInvoice & WorkOrder
        $paidVendorInvoice = new VendorInvoice(['company_id' => $company->id, 'status' => 'paid']);
        $this->assertFalse(Gate::allows('update', $paidVendorInvoice));
        $this->assertFalse(Gate::allows('delete', $paidVendorInvoice));

        $inProgressWorkOrder = new WorkOrder(['company_id' => $company->id, 'status' => 'in_progress']);
        $completedWorkOrder = new WorkOrder(['company_id' => $company->id, 'status' => 'completed']);
        $this->assertTrue(Gate::allows('delete', $inProgressWorkOrder));
        $this->assertFalse(Gate::allows('delete', $completedWorkOrder));
    }
}
