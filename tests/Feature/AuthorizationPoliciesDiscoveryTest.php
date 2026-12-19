<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Asset;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\Permission;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceiving;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceLocation;
use App\Models\ServiceReport;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use App\Models\WorkOrder;
use App\Policies\AssetPolicy;
use App\Policies\CompanyMembershipPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\CustomerPaymentPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\InventoryItemPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\PermissionPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\PurchaseReceivingPolicy;
use App\Policies\QuotationPolicy;
use App\Policies\RolePolicy;
use App\Policies\ServiceLocationPolicy;
use App\Policies\ServicePolicy;
use App\Policies\ServiceReportPolicy;
use App\Policies\VendorInvoicePolicy;
use App\Policies\VendorPolicy;
use App\Policies\WorkOrderPolicy;
use App\Services\CompanyContextService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationPoliciesDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_laravel_discovers_all_19_domain_and_rbac_policies(): void
    {
        $expectedMappings = [
            Company::class => CompanyPolicy::class,
            CompanyMembership::class => CompanyMembershipPolicy::class,
            Role::class => RolePolicy::class,
            Permission::class => PermissionPolicy::class,
            Customer::class => CustomerPolicy::class,
            ServiceLocation::class => ServiceLocationPolicy::class,
            Service::class => ServicePolicy::class,
            Asset::class => AssetPolicy::class,
            InventoryItem::class => InventoryItemPolicy::class,
            Quotation::class => QuotationPolicy::class,
            WorkOrder::class => WorkOrderPolicy::class,
            ServiceReport::class => ServiceReportPolicy::class,
            Invoice::class => InvoicePolicy::class,
            CustomerPayment::class => CustomerPaymentPolicy::class,
            Vendor::class => VendorPolicy::class,
            PurchaseOrder::class => PurchaseOrderPolicy::class,
            PurchaseReceiving::class => PurchaseReceivingPolicy::class,
            VendorInvoice::class => VendorInvoicePolicy::class,
            Expense::class => ExpensePolicy::class,
        ];

        foreach ($expectedMappings as $modelClass => $policyClass) {
            $resolvedPolicy = Gate::getPolicyFor($modelClass);

            $this->assertInstanceOf($policyClass, $resolvedPolicy);
        }
    }

    public function test_policies_enforce_role_permissions_for_class_abilities(): void
    {
        $this->seed(PermissionSeeder::class);

        $owner = User::factory()->create();
        $technician = User::factory()->create();

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $technicianRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $company = Company::create(['name' => 'Policy Gate Co', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $technician->id,
            'role_id' => $technicianRole->id,
            'status' => 'active',
        ]);

        // Owner can view/create Customers and Invoices
        $this->actingAs($owner);
        $this->assertTrue(Gate::allows('viewAny', Customer::class));
        $this->assertTrue(Gate::allows('create', Customer::class));
        $this->assertTrue(Gate::allows('viewAny', Invoice::class));
        $this->assertTrue(Gate::allows('create', Invoice::class));

        // Technician can view/create WorkOrders/ServiceReports, but cannot access Customers or Invoices
        $this->actingAs($technician);
        app(CompanyContextService::class)->clear();

        $this->assertTrue(Gate::allows('viewAny', WorkOrder::class));
        $this->assertTrue(Gate::allows('create', ServiceReport::class));
        $this->assertFalse(Gate::allows('create', WorkOrder::class));
        $this->assertFalse(Gate::allows('viewAny', Customer::class));
        $this->assertFalse(Gate::allows('viewAny', Invoice::class));
    }
}
