<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Livewire\CompanySwitcher;
use App\Livewire\Memberships\Index as MembershipsIndex;
use App\Models\Asset;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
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
use App\Models\Service;
use App\Models\ServiceLocation;
use App\Models\ServiceReport;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use App\Models\VendorInvoicePayment;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderMaterial;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use Tests\TestCase;

class CrossCompanyDataAccessPreventionTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_a_owner_cannot_view_update_or_delete_any_company_b_records(): void
    {
        $this->seed(PermissionSeeder::class);

        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Tenant Alpha', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Tenant Beta', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $ownerA->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $membershipB = CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $ownerB->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $recordsA = $this->buildCompanyRecordGraph($companyA);
        $recordsB = $this->buildCompanyRecordGraph($companyB);

        $this->actingAs($ownerA);

        // Owner A can access Company A records across every module
        $this->assertTrue(Gate::allows('view', $recordsA['customer']));
        $this->assertTrue(Gate::allows('update', $recordsA['invoice']));
        $this->assertTrue(Gate::allows('delete', $recordsA['workOrder']));
        $this->assertTrue(Gate::allows('view', $recordsA['inventoryTransaction']));

        // Owner A is strictly blocked from ALL Company B records across all 25 tenant models
        $this->assertFalse(Gate::allows('view', $companyB));
        $this->assertFalse(Gate::allows('update', $companyB));
        $this->assertFalse(Gate::allows('switch', $companyB));
        $this->assertFalse(Gate::allows('view', $membershipB));
        $this->assertFalse(Gate::allows('assignRole', $membershipB));

        foreach ($recordsB as $key => $record) {
            $this->assertFalse(Gate::allows('view', $record), "Expected view denied for Company B [{$key}].");
            $this->assertFalse(Gate::allows('update', $record), "Expected update denied for Company B [{$key}].");
            $this->assertFalse(Gate::allows('delete', $record), "Expected delete denied for Company B [{$key}].");
        }
    }

    public function test_dual_company_user_cannot_access_inactive_workspace_records_before_or_after_switching(): void
    {
        $this->seed(PermissionSeeder::class);

        $dualUser = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Owner Co', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Tech Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $dualUser->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $dualUser->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $recordsA = $this->buildCompanyRecordGraph($companyA);
        $recordsB = $this->buildCompanyRecordGraph($companyB);

        $this->actingAs($dualUser);

        // Active in Company A (Owner): A records pass, B operational/financial records fail (even though dualUser is a member of B!)
        $this->assertTrue(Gate::allows('view', $recordsA['workOrder']));
        $this->assertTrue(Gate::allows('update', $recordsA['invoice']));
        $this->assertFalse(Gate::allows('view', $recordsB['workOrder']));
        $this->assertFalse(Gate::allows('view', $recordsB['invoice']));
        $this->assertFalse(Gate::allows('update', $companyB));

        // Switch to Company B (Technician): Company B work order view allowed; Company A becomes forbidden immediately!
        app(CompanyContextService::class)->switchCompany($companyB->id);

        $this->assertTrue(Gate::allows('view', $recordsB['workOrder']));
        $this->assertFalse(Gate::allows('view', $recordsB['invoice']));
        $this->assertFalse(Gate::allows('view', $recordsA['workOrder']));
        $this->assertFalse(Gate::allows('update', $recordsA['invoice']));
        $this->assertFalse(Gate::allows('delete', $recordsA['customer']));
    }

    public function test_http_query_tampering_and_livewire_cross_company_mutations_are_blocked(): void
    {
        Log::spy();
        $this->seed(PermissionSeeder::class);

        $ownerA = User::factory()->create();
        $targetUserB = User::factory()->create();
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Sec', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Sec', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $ownerA->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $membershipB = CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $targetUserB->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($ownerA);

        // Tampering company_id in query string across tenant routes fails with 403
        $this->get(route('dashboard', ['company_id' => $companyB->id]))->assertForbidden();
        $this->get(route('roles.index', ['company_id' => $companyB->id]))->assertForbidden();
        $this->get(route('members.index', ['company_id' => $companyB->id]))->assertForbidden();

        // Attempting to switch into foreign Company B via Livewire fails with 403 and preserves session A
        Livewire::test(CompanySwitcher::class)
            ->call('switchCompany', $companyB->id)
            ->assertForbidden();
        $this->assertSame($companyA->id, Session::get(CompanyContextService::SESSION_KEY));

        // Attempting to assign a role on foreign Company B's membership fails with 403 and leaves B untouched
        Livewire::test(MembershipsIndex::class)
            ->set("selectedRoles.{$membershipB->id}", $managerRole->id)
            ->call('assignRole', $membershipB->id)
            ->assertForbidden();
        $this->assertSame($technicianRole->id, $membershipB->fresh()?->role_id);

        Log::shouldHaveReceived('warning')->atLeast()->times(4);
    }

    /**
     * Build a connected in-memory tenant record graph covering every domain model.
     *
     * @return array<string, Model>
     */
    protected function buildCompanyRecordGraph(Company $company): array
    {
        $customer = new Customer(['company_id' => $company->id, 'status' => 'active']);
        $location = (new ServiceLocation(['company_id' => $company->id, 'status' => 'active']))
            ->setRelation('customer', $customer);
        $service = new Service(['company_id' => $company->id, 'status' => 'active']);
        $asset = new Asset(['company_id' => $company->id, 'status' => 'active']);
        $inventoryItem = new InventoryItem(['company_id' => $company->id, 'status' => 'active']);
        $inventoryTransaction = (new InventoryTransaction(['company_id' => $company->id]))
            ->setRelation('inventoryItem', $inventoryItem);
        $quotation = new Quotation(['company_id' => $company->id, 'status' => 'draft']);
        $quotationItem = (new QuotationItem)->setRelation('quotation', $quotation);
        $workOrder = new WorkOrder(['company_id' => $company->id, 'status' => 'in_progress']);
        $workOrderAssignment = (new WorkOrderAssignment(['company_id' => $company->id]))
            ->setRelation('workOrder', $workOrder);
        $serviceReport = (new ServiceReport(['company_id' => $company->id]))
            ->setRelation('workOrder', $workOrder);
        $workOrderMaterial = (new WorkOrderMaterial(['company_id' => $company->id]))
            ->setRelation('workOrder', $workOrder);
        $invoice = new Invoice(['company_id' => $company->id, 'status' => 'draft']);
        $invoiceItem = (new InvoiceItem)->setRelation('invoice', $invoice);
        $customerPayment = new CustomerPayment(['company_id' => $company->id]);
        $vendor = new Vendor(['company_id' => $company->id, 'status' => 'active']);
        $purchaseOrder = new PurchaseOrder(['company_id' => $company->id, 'status' => 'draft']);
        $purchaseOrderItem = (new PurchaseOrderItem)->setRelation('purchaseOrder', $purchaseOrder);
        $purchaseReceiving = new PurchaseReceiving(['company_id' => $company->id, 'status' => 'draft']);
        $purchaseReceivingItem = (new PurchaseReceivingItem)->setRelation('purchaseReceiving', $purchaseReceiving);
        $vendorInvoice = new VendorInvoice(['company_id' => $company->id, 'status' => 'draft']);
        $vendorInvoicePayment = (new VendorInvoicePayment(['company_id' => $company->id]))
            ->setRelation('vendorInvoice', $vendorInvoice);
        $expense = new Expense(['company_id' => $company->id]);

        return [
            'customer' => $customer,
            'serviceLocation' => $location,
            'service' => $service,
            'asset' => $asset,
            'inventoryItem' => $inventoryItem,
            'inventoryTransaction' => $inventoryTransaction,
            'quotation' => $quotation,
            'quotationItem' => $quotationItem,
            'workOrder' => $workOrder,
            'workOrderAssignment' => $workOrderAssignment,
            'serviceReport' => $serviceReport,
            'workOrderMaterial' => $workOrderMaterial,
            'invoice' => $invoice,
            'invoiceItem' => $invoiceItem,
            'customerPayment' => $customerPayment,
            'vendor' => $vendor,
            'purchaseOrder' => $purchaseOrder,
            'purchaseOrderItem' => $purchaseOrderItem,
            'purchaseReceiving' => $purchaseReceiving,
            'purchaseReceivingItem' => $purchaseReceivingItem,
            'vendorInvoice' => $vendorInvoice,
            'vendorInvoicePayment' => $vendorInvoicePayment,
            'expense' => $expense,
        ];
    }
}
