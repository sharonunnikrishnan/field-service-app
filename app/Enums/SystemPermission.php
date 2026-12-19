<?php

namespace App\Enums;

enum SystemPermission: string
{
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersEdit = 'users.edit';
    case UsersDelete = 'users.delete';
    case RolesManage = 'roles.manage';

    case CustomersView = 'customers.view';
    case CustomersManage = 'customers.manage';

    case ServicesView = 'services.view';
    case ServicesManage = 'services.manage';

    case WorkOrdersView = 'work_orders.view';
    case WorkOrdersCreate = 'work_orders.create';
    case WorkOrdersEdit = 'work_orders.edit';
    case WorkOrdersDelete = 'work_orders.delete';
    case WorkOrdersAssign = 'work_orders.assign';
    case ServiceReportsView = 'service_reports.view';
    case ServiceReportsCreate = 'service_reports.create';

    case AssetsView = 'assets.view';
    case AssetsManage = 'assets.manage';

    case InventoryView = 'inventory.view';
    case InventoryManage = 'inventory.manage';

    case QuotationsView = 'quotations.view';
    case QuotationsManage = 'quotations.manage';
    case InvoicesView = 'invoices.view';
    case InvoicesManage = 'invoices.manage';
    case PaymentsView = 'payments.view';
    case PaymentsRecord = 'payments.record';

    case VendorsView = 'vendors.view';
    case VendorsManage = 'vendors.manage';
    case PurchaseOrdersView = 'purchase_orders.view';
    case PurchaseOrdersManage = 'purchase_orders.manage';

    case ExpensesView = 'expenses.view';
    case ExpensesManage = 'expenses.manage';
    case CompanySettings = 'company.settings';

    public function label(): string
    {
        return match ($this) {
            self::UsersView => 'View Users',
            self::UsersCreate => 'Create Users',
            self::UsersEdit => 'Edit Users',
            self::UsersDelete => 'Delete Users',
            self::RolesManage => 'Manage Roles & Permissions',
            self::CustomersView => 'View Customers',
            self::CustomersManage => 'Manage Customers',
            self::ServicesView => 'View Services',
            self::ServicesManage => 'Manage Services',
            self::WorkOrdersView => 'View Work Orders',
            self::WorkOrdersCreate => 'Create Work Orders',
            self::WorkOrdersEdit => 'Edit Work Orders',
            self::WorkOrdersDelete => 'Delete Work Orders',
            self::WorkOrdersAssign => 'Assign Work Orders',
            self::ServiceReportsView => 'View Service Reports',
            self::ServiceReportsCreate => 'Create Service Reports',
            self::AssetsView => 'View Assets',
            self::AssetsManage => 'Manage Assets',
            self::InventoryView => 'View Inventory',
            self::InventoryManage => 'Manage Inventory',
            self::QuotationsView => 'View Quotations',
            self::QuotationsManage => 'Manage Quotations',
            self::InvoicesView => 'View Invoices',
            self::InvoicesManage => 'Manage Invoices',
            self::PaymentsView => 'View Payments',
            self::PaymentsRecord => 'Record Payments',
            self::VendorsView => 'View Vendors',
            self::VendorsManage => 'Manage Vendors',
            self::PurchaseOrdersView => 'View Purchase Orders',
            self::PurchaseOrdersManage => 'Manage Purchase Orders',
            self::ExpensesView => 'View Expenses',
            self::ExpensesManage => 'Manage Expenses',
            self::CompanySettings => 'Manage Company Settings',
        };
    }

    public function module(): string
    {
        return match ($this) {
            self::UsersView,
            self::UsersCreate,
            self::UsersEdit,
            self::UsersDelete,
            self::RolesManage => 'Users & Access',

            self::CustomersView,
            self::CustomersManage => 'Customers & Locations',

            self::ServicesView,
            self::ServicesManage => 'Services',

            self::WorkOrdersView,
            self::WorkOrdersCreate,
            self::WorkOrdersEdit,
            self::WorkOrdersDelete,
            self::WorkOrdersAssign,
            self::ServiceReportsView,
            self::ServiceReportsCreate => 'Work Orders & Reports',

            self::AssetsView,
            self::AssetsManage => 'Assets',

            self::InventoryView,
            self::InventoryManage => 'Inventory',

            self::QuotationsView,
            self::QuotationsManage,
            self::InvoicesView,
            self::InvoicesManage,
            self::PaymentsView,
            self::PaymentsRecord => 'Billing & Payments',

            self::VendorsView,
            self::VendorsManage,
            self::PurchaseOrdersView,
            self::PurchaseOrdersManage => 'Vendors & Purchasing',

            self::ExpensesView,
            self::ExpensesManage,
            self::CompanySettings => 'Expenses & Settings',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases(),
        );
    }

    /**
     * Default canonical permission slugs assigned to each system MVP role.
     *
     * @return list<string>
     */
    public static function defaultSlugsFor(CompanyRole $role): array
    {
        return match ($role) {
            CompanyRole::Owner, CompanyRole::Admin => self::values(),
            CompanyRole::Manager => [
                self::UsersView->value,
                self::CustomersView->value,
                self::CustomersManage->value,
                self::ServicesView->value,
                self::ServicesManage->value,
                self::WorkOrdersView->value,
                self::WorkOrdersCreate->value,
                self::WorkOrdersEdit->value,
                self::WorkOrdersAssign->value,
                self::ServiceReportsView->value,
                self::ServiceReportsCreate->value,
                self::AssetsView->value,
                self::AssetsManage->value,
                self::InventoryView->value,
                self::InventoryManage->value,
                self::QuotationsView->value,
                self::QuotationsManage->value,
                self::InvoicesView->value,
                self::InvoicesManage->value,
                self::PaymentsView->value,
                self::PaymentsRecord->value,
                self::VendorsView->value,
                self::PurchaseOrdersView->value,
                self::PurchaseOrdersManage->value,
                self::ExpensesView->value,
                self::ExpensesManage->value,
            ],
            CompanyRole::Technician => [
                self::WorkOrdersView->value,
                self::WorkOrdersEdit->value,
                self::ServiceReportsView->value,
                self::ServiceReportsCreate->value,
                self::AssetsView->value,
                self::InventoryView->value,
            ],
        };
    }
}
