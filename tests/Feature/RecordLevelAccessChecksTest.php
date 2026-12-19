<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceiving;
use App\Models\PurchaseReceivingItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Role;
use App\Models\ServiceLocation;
use App\Models\ServiceReport;
use App\Models\User;
use App\Models\VendorInvoice;
use App\Models\VendorInvoicePayment;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderMaterial;
use App\Policies\InventoryTransactionPolicy;
use App\Policies\InvoiceItemPolicy;
use App\Policies\PurchaseOrderItemPolicy;
use App\Policies\PurchaseReceivingItemPolicy;
use App\Policies\QuotationItemPolicy;
use App\Policies\VendorInvoicePaymentPolicy;
use App\Policies\WorkOrderAssignmentPolicy;
use App\Policies\WorkOrderMaterialPolicy;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RecordLevelAccessChecksTest extends TestCase
{
    use RefreshDatabase;

    public function test_laravel_discovers_all_8_child_and_ledger_policies(): void
    {
        $mappings = [
            QuotationItem::class => QuotationItemPolicy::class,
            InvoiceItem::class => InvoiceItemPolicy::class,
            PurchaseOrderItem::class => PurchaseOrderItemPolicy::class,
            PurchaseReceivingItem::class => PurchaseReceivingItemPolicy::class,
            WorkOrderAssignment::class => WorkOrderAssignmentPolicy::class,
            WorkOrderMaterial::class => WorkOrderMaterialPolicy::class,
            InventoryTransaction::class => InventoryTransactionPolicy::class,
            VendorInvoicePayment::class => VendorInvoicePaymentPolicy::class,
        ];

        foreach ($mappings as $modelClass => $policyClass) {
            $this->assertInstanceOf($policyClass, Gate::getPolicyFor($modelClass));
        }
    }

    public function test_direct_and_indirect_child_records_enforce_active_company_ownership(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $technician = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $technician->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        // Direct persisted Customer + ServiceLocation + Quotation + QuotationItem in Company A & B
        $customerA = Customer::create(['company_id' => $companyA->id, 'name' => 'Customer A', 'status' => 'active']);
        $customerB = Customer::create(['company_id' => $companyB->id, 'name' => 'Customer B', 'status' => 'active']);

        $locationA = ServiceLocation::create(['company_id' => $companyA->id, 'customer_id' => $customerA->id, 'name' => 'Site A', 'status' => 'active']);
        $locationB = ServiceLocation::create(['company_id' => $companyB->id, 'customer_id' => $customerB->id, 'name' => 'Site B', 'status' => 'active']);

        $quotationA = Quotation::create([
            'company_id' => $companyA->id,
            'customer_id' => $customerA->id,
            'service_location_id' => $locationA->id,
            'created_by_user_id' => $owner->id,
            'quotation_number' => 'QT-A-001',
            'quotation_date' => '2026-12-01',
            'status' => 'draft',
            'subtotal' => 100.00,
            'total_amount' => 100.00,
        ]);
        $quotationB = Quotation::create([
            'company_id' => $companyB->id,
            'customer_id' => $customerB->id,
            'service_location_id' => $locationB->id,
            'created_by_user_id' => $owner->id,
            'quotation_number' => 'QT-B-001',
            'quotation_date' => '2026-12-01',
            'status' => 'draft',
            'subtotal' => 100.00,
            'total_amount' => 100.00,
        ]);

        $quoteItemA = QuotationItem::create([
            'quotation_id' => $quotationA->id,
            'description' => 'Company A HVAC service',
            'quantity' => 1,
            'unit_price' => 100,
            'tax_rate' => 0,
            'discount_amount' => 0,
            'line_total' => 100,
        ]);
        $quoteItemB = QuotationItem::create([
            'quotation_id' => $quotationB->id,
            'description' => 'Company B HVAC service',
            'quantity' => 1,
            'unit_price' => 100,
            'tax_rate' => 0,
            'discount_amount' => 0,
            'line_total' => 100,
        ]);

        // Hydrated invoice/PO items (without direct company_id column)
        $invoiceA = new Invoice(['company_id' => $companyA->id]);
        $invoiceB = new Invoice(['company_id' => $companyB->id]);
        $invoiceItemA = (new InvoiceItem)->setRelation('invoice', $invoiceA);
        $invoiceItemB = (new InvoiceItem)->setRelation('invoice', $invoiceB);

        $poA = new PurchaseOrder(['company_id' => $companyA->id]);
        $poB = new PurchaseOrder(['company_id' => $companyB->id]);
        $poItemA = (new PurchaseOrderItem)->setRelation('purchaseOrder', $poA);
        $poItemB = (new PurchaseOrderItem)->setRelation('purchaseOrder', $poB);

        $receivingA = new PurchaseReceiving(['company_id' => $companyA->id]);
        $receivingB = new PurchaseReceiving(['company_id' => $companyB->id]);
        $receivingItemA = (new PurchaseReceivingItem)->setRelation('purchaseReceiving', $receivingA);
        $receivingItemB = (new PurchaseReceivingItem)->setRelation('purchaseReceiving', $receivingB);

        // Company A Owner passes Company A records & fails ALL Company B records
        $this->actingAs($owner);

        $this->assertTrue(Gate::allows('view', $customerA));
        $this->assertTrue(Gate::allows('update', $locationA));
        $this->assertTrue(Gate::allows('view', $quoteItemA));
        $this->assertTrue(Gate::allows('update', $quoteItemA));
        $this->assertTrue(Gate::allows('delete', $invoiceItemA));
        $this->assertTrue(Gate::allows('update', $poItemA));
        $this->assertTrue(Gate::allows('view', $receivingItemA));

        $this->assertFalse(Gate::allows('view', $customerB));
        $this->assertFalse(Gate::allows('view', $locationB));
        $this->assertFalse(Gate::allows('view', $quoteItemB));
        $this->assertFalse(Gate::allows('update', $quoteItemB));
        $this->assertFalse(Gate::allows('view', $invoiceItemB));
        $this->assertFalse(Gate::allows('update', $poItemB));
        $this->assertFalse(Gate::allows('view', $receivingItemB));

        // Company A Technician cannot view/update Company A quotation items (lacks quotations permission)
        $this->actingAs($technician);
        app(CompanyContextService::class)->clear();

        $this->assertFalse(Gate::allows('view', $quoteItemA));
        $this->assertFalse(Gate::allows('view', $invoiceItemA));
    }

    public function test_parent_child_company_mismatch_and_orphan_records_are_denied(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Matching child + parent in Company A succeeds
        $customerA = new Customer(['company_id' => $companyA->id]);
        $locationValid = (new ServiceLocation(['company_id' => $companyA->id]))->setRelation('customer', $customerA);
        $this->assertTrue(Gate::allows('update', $locationValid));

        // Mismatched child (company A) pointing to parent in company B is DENIED
        $customerB = new Customer(['company_id' => $companyB->id]);
        $locationForged = (new ServiceLocation(['company_id' => $companyA->id]))->setRelation('customer', $customerB);
        $this->assertFalse(Gate::allows('view', $locationForged));
        $this->assertFalse(Gate::allows('update', $locationForged));

        // Same parent-child cross-tenant mismatch check across WorkOrder / Inventory / VendorInvoice children
        $workOrderA = new WorkOrder(['company_id' => $companyA->id]);
        $workOrderB = new WorkOrder(['company_id' => $companyB->id]);

        $assignmentValid = (new WorkOrderAssignment(['company_id' => $companyA->id]))->setRelation('workOrder', $workOrderA);
        $assignmentForged = (new WorkOrderAssignment(['company_id' => $companyA->id]))->setRelation('workOrder', $workOrderB);
        $this->assertTrue(Gate::allows('update', $assignmentValid));
        $this->assertFalse(Gate::allows('update', $assignmentForged));

        $reportForged = (new ServiceReport(['company_id' => $companyA->id]))->setRelation('workOrder', $workOrderB);
        $this->assertFalse(Gate::allows('view', $reportForged));

        $materialForged = (new WorkOrderMaterial(['company_id' => $companyA->id]))->setRelation('workOrder', $workOrderB);
        $this->assertFalse(Gate::allows('delete', $materialForged));

        $inventoryForged = (new InventoryTransaction(['company_id' => $companyA->id]))
            ->setRelation('inventoryItem', new InventoryItem(['company_id' => $companyB->id]));
        $this->assertFalse(Gate::allows('view', $inventoryForged));

        $vendorPayForged = (new VendorInvoicePayment(['company_id' => $companyA->id]))
            ->setRelation('vendorInvoice', new VendorInvoice(['company_id' => $companyB->id]));
        $this->assertFalse(Gate::allows('update', $vendorPayForged));

        // Unlinked orphan line item without loaded parent safely denies access
        $orphanQuoteItem = new QuotationItem(['description' => 'Orphan']);
        $this->assertFalse(Gate::allows('view', $orphanQuoteItem));
    }
}
