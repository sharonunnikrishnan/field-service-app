<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Events\CompanyMembershipRoleAssigned;
use App\Events\CustomerPaymentRecorded;
use App\Events\InvoiceIssued;
use App\Events\WorkOrderAssigned;
use App\Events\WorkOrderCompleted;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceLocation;
use App\Models\User;
use App\Models\WorkOrder;
use App\Notifications\CompanyRoleAssignedNotification;
use App\Notifications\InvoiceIssuedNotification;
use App\Notifications\PaymentRecordedNotification;
use App\Notifications\WorkOrderAssignedNotification;
use App\Notifications\WorkOrderCompletedNotification;
use App\Services\CompanyMembershipService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WorkflowNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_assignment_and_work_order_notifications_deliver_only_to_active_company_members(): void
    {
        $this->seed(PermissionSeeder::class);
        Notification::fake();

        $owner = User::factory()->create(['status' => 'active']);
        $technician = User::factory()->create(['status' => 'active']);
        $outsider = User::factory()->create(['status' => 'active']);
        $inactiveMember = User::factory()->create(['status' => 'active']);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $techRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();
        $managerRole = Role::query()->where('slug', CompanyRole::Manager->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Facilities', 'status' => 'active']);

        $ownerMembership = CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
        $techMembership = CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $technician->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);
        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $inactiveMember->id,
            'role_id' => $techRole->id,
            'status' => 'inactive',
        ]);
        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $outsider->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        // Live integration: assigning a new role notifies the target member, skips unchanged role saves.
        $membershipService = app(CompanyMembershipService::class);
        $membershipService->assignRole($companyA->id, $techMembership->id, $managerRole->id, $ownerMembership);

        Notification::assertSentTo(
            $technician,
            CompanyRoleAssignedNotification::class,
            static fn (CompanyRoleAssignedNotification $n): bool => $n->companyId === $companyA->id
                && $n->roleName === $managerRole->name
                && str_contains($n->toMail($technician)->subject, '[Alpha Facilities]'),
        );

        // Self-role change skips notification.
        CompanyMembershipRoleAssigned::dispatch($companyA->id, $ownerMembership->id, $owner->id, 'Owner', 'Alpha Facilities', $owner->id);
        Notification::assertNotSentTo($owner, CompanyRoleAssignedNotification::class);

        // Work order setup
        $customer = Customer::create(['company_id' => $companyA->id, 'name' => 'Acme Mall']);
        $location = ServiceLocation::create(['company_id' => $companyA->id, 'customer_id' => $customer->id, 'name' => 'North Wing']);
        $service = Service::create(['company_id' => $companyA->id, 'name' => 'HVAC Inspection', 'default_price' => 150]);

        $workOrder = WorkOrder::create([
            'company_id' => $companyA->id,
            'customer_id' => $customer->id,
            'service_location_id' => $location->id,
            'service_id' => $service->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Quarterly Chiller Check',
            'priority' => 'high',
            'status' => 'open',
        ]);

        // Active member technician receives WorkOrderAssignedNotification.
        WorkOrderAssigned::dispatch($companyA->id, $workOrder, $technician->id, $owner->id);

        Notification::assertSentTo(
            $technician,
            WorkOrderAssignedNotification::class,
            static fn (WorkOrderAssignedNotification $n): bool => $n->workOrderId === $workOrder->id
                && $n->customerName === 'Acme Mall'
                && $n->locationName === 'North Wing',
        );

        // Cross-company outsider and inactive company member MUST NOT receive assignment notifications.
        WorkOrderAssigned::dispatch($companyA->id, $workOrder, $outsider->id, $owner->id);
        WorkOrderAssigned::dispatch($companyA->id, $workOrder, $inactiveMember->id, $owner->id);

        Notification::assertNotSentTo($outsider, WorkOrderAssignedNotification::class);
        Notification::assertNotSentTo($inactiveMember, WorkOrderAssignedNotification::class);

        // Work order completion notifies the creator when completed by the technician.
        WorkOrderCompleted::dispatch($companyA->id, $workOrder, $technician->id);

        Notification::assertSentTo(
            $owner,
            WorkOrderCompletedNotification::class,
            static fn (WorkOrderCompletedNotification $n): bool => $n->workOrderId === $workOrder->id,
        );
    }

    public function test_invoice_issued_and_payment_recorded_notifications_deliver_via_on_demand_customer_mail(): void
    {
        Notification::fake();

        $companyA = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Facilities', 'status' => 'active']);

        $customerWithEmail = Customer::create([
            'company_id' => $companyA->id,
            'name' => 'Horizon Towers',
            'email' => 'billing@horizon.example',
        ]);
        $customerWithoutEmail = Customer::create([
            'company_id' => $companyA->id,
            'name' => 'Cash Walk-In',
            'email' => null,
        ]);

        $invoice = Invoice::create([
            'company_id' => $companyA->id,
            'customer_id' => $customerWithEmail->id,
            'invoice_number' => 'INV-2026-001',
            'invoice_date' => '2026-12-18',
            'due_date' => '2027-01-17',
            'status' => 'sent',
            'subtotal' => 500,
            'tax_amount' => 50,
            'discount_amount' => 0,
            'total_amount' => 550,
        ]);

        $noEmailInvoice = Invoice::create([
            'company_id' => $companyA->id,
            'customer_id' => $customerWithoutEmail->id,
            'invoice_number' => 'INV-2026-002',
            'invoice_date' => '2026-12-18',
            'status' => 'sent',
            'total_amount' => 100,
        ]);

        // Cross-company mismatch must be blocked quietly.
        InvoiceIssued::dispatch($companyB->id, $invoice);
        Notification::assertNothingSent();

        // Valid invoice triggers on-demand mail notification.
        InvoiceIssued::dispatch($companyA->id, $invoice);
        Notification::assertSentOnDemand(
            InvoiceIssuedNotification::class,
            static fn (InvoiceIssuedNotification $n, array $channels, AnonymousNotifiable $notifiable): bool => ($notifiable->routes['mail'] ?? null) === 'billing@horizon.example'
                && $n->invoiceNumber === 'INV-2026-001'
                && $n->totalAmount === '550.00',
        );

        // Customer without email skips safely without failing.
        InvoiceIssued::dispatch($companyA->id, $noEmailInvoice);
        Notification::assertSentOnDemandTimes(InvoiceIssuedNotification::class, 1);

        // Customer payment receipt notification.
        $payment = CustomerPayment::create([
            'company_id' => $companyA->id,
            'customer_id' => $customerWithEmail->id,
            'invoice_id' => $invoice->id,
            'payment_date' => '2026-12-18',
            'amount' => 300,
            'payment_method' => 'bank_transfer',
            'reference' => 'UTR-88412',
        ]);

        CustomerPaymentRecorded::dispatch($companyA->id, $payment);

        Notification::assertSentOnDemand(
            PaymentRecordedNotification::class,
            static fn (PaymentRecordedNotification $n, array $channels, AnonymousNotifiable $notifiable): bool => ($notifiable->routes['mail'] ?? null) === 'billing@horizon.example'
                && $n->amount === '300.00'
                && $n->reference === 'UTR-88412',
        );
    }
}
