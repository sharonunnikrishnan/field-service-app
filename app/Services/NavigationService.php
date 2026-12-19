<?php

namespace App\Services;

use App\Enums\SystemPermission;
use Illuminate\Support\Facades\Route;

class NavigationService
{
    public function __construct(
        protected readonly CompanyContextService $companyContext,
    ) {}

    public function homeRoute(): string
    {
        return $this->companyContext->hasCompany()
            ? route('dashboard')
            : route('company.onboarding');
    }

    /**
     * Build company-context and permission-filtered sidebar navigation groups.
     *
     * @return list<array{
     *     heading: string,
     *     items: list<array{
     *         label: string,
     *         icon: string,
     *         href: string,
     *         current: bool,
     *         test_id: string,
     *     }>,
     * }>
     */
    public function groups(): array
    {
        $hasCompany = $this->companyContext->hasCompany();

        $rawGroups = [
            [
                'heading' => 'Platform',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'home',
                        'route' => 'dashboard',
                        'active' => ['dashboard'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [],
                        'test_id' => 'nav-dashboard',
                    ],
                    [
                        'label' => 'Set Up Company',
                        'icon' => 'building-office-2',
                        'route' => 'company.onboarding',
                        'active' => ['company.onboarding'],
                        'requires_company' => false,
                        'requires_no_company' => true,
                        'permissions' => [],
                        'test_id' => 'nav-company-onboarding',
                    ],
                    [
                        'label' => 'Projects',
                        'icon' => 'folder-plus',
                        'route' => 'projects',
                        'active' => ['projects'],
                        'requires_company' => false,
                        'requires_no_company' => false,
                        'permissions' => [],
                        'test_id' => 'nav-projects',
                    ],
                ],
            ],
            [
                'heading' => 'Operations',
                'items' => [
                    [
                        'label' => 'Work Orders',
                        'icon' => 'clipboard-document-list',
                        'route' => 'work-orders.index',
                        'active' => ['work-orders.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::WorkOrdersView,
                            SystemPermission::WorkOrdersCreate,
                            SystemPermission::WorkOrdersEdit,
                            SystemPermission::WorkOrdersDelete,
                            SystemPermission::WorkOrdersAssign,
                        ],
                        'test_id' => 'nav-work-orders',
                    ],
                    [
                        'label' => 'Service Reports',
                        'icon' => 'document-text',
                        'route' => 'service-reports.index',
                        'active' => ['service-reports.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::ServiceReportsView,
                            SystemPermission::ServiceReportsCreate,
                        ],
                        'test_id' => 'nav-service-reports',
                    ],
                    [
                        'label' => 'Quotations',
                        'icon' => 'document-check',
                        'route' => 'quotations.index',
                        'active' => ['quotations.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::QuotationsView,
                            SystemPermission::QuotationsManage,
                        ],
                        'test_id' => 'nav-quotations',
                    ],
                ],
            ],
            [
                'heading' => 'Customers & Catalog',
                'items' => [
                    [
                        'label' => 'Customers',
                        'icon' => 'building-storefront',
                        'route' => 'customers.index',
                        'active' => ['customers.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::CustomersView,
                            SystemPermission::CustomersManage,
                        ],
                        'test_id' => 'nav-customers',
                    ],
                    [
                        'label' => 'Service Locations',
                        'icon' => 'map-pin',
                        'route' => 'service-locations.index',
                        'active' => ['service-locations.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::CustomersView,
                            SystemPermission::CustomersManage,
                        ],
                        'test_id' => 'nav-service-locations',
                    ],
                    [
                        'label' => 'Services',
                        'icon' => 'wrench-screwdriver',
                        'route' => 'services.index',
                        'active' => ['services.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::ServicesView,
                            SystemPermission::ServicesManage,
                        ],
                        'test_id' => 'nav-services',
                    ],
                    [
                        'label' => 'Assets',
                        'icon' => 'cube',
                        'route' => 'assets.index',
                        'active' => ['assets.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::AssetsView,
                            SystemPermission::AssetsManage,
                        ],
                        'test_id' => 'nav-assets',
                    ],
                    [
                        'label' => 'Inventory',
                        'icon' => 'archive-box',
                        'route' => 'inventory.index',
                        'active' => ['inventory.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::InventoryView,
                            SystemPermission::InventoryManage,
                        ],
                        'test_id' => 'nav-inventory',
                    ],
                ],
            ],
            [
                'heading' => 'Billing & Purchasing',
                'items' => [
                    [
                        'label' => 'Invoices',
                        'icon' => 'receipt-percent',
                        'route' => 'invoices.index',
                        'active' => ['invoices.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::InvoicesView,
                            SystemPermission::InvoicesManage,
                        ],
                        'test_id' => 'nav-invoices',
                    ],
                    [
                        'label' => 'Customer Payments',
                        'icon' => 'banknotes',
                        'route' => 'payments.index',
                        'active' => ['payments.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::PaymentsView,
                            SystemPermission::PaymentsRecord,
                        ],
                        'test_id' => 'nav-payments',
                    ],
                    [
                        'label' => 'Vendors',
                        'icon' => 'truck',
                        'route' => 'vendors.index',
                        'active' => ['vendors.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::VendorsView,
                            SystemPermission::VendorsManage,
                        ],
                        'test_id' => 'nav-vendors',
                    ],
                    [
                        'label' => 'Purchase Orders',
                        'icon' => 'shopping-cart',
                        'route' => 'purchase-orders.index',
                        'active' => ['purchase-orders.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::PurchaseOrdersView,
                            SystemPermission::PurchaseOrdersManage,
                        ],
                        'test_id' => 'nav-purchase-orders',
                    ],
                    [
                        'label' => 'Purchase Receivings',
                        'icon' => 'inbox-arrow-down',
                        'route' => 'purchase-receivings.index',
                        'active' => ['purchase-receivings.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::PurchaseOrdersView,
                            SystemPermission::PurchaseOrdersManage,
                        ],
                        'test_id' => 'nav-purchase-receivings',
                    ],
                    [
                        'label' => 'Vendor Invoices',
                        'icon' => 'document-currency-dollar',
                        'route' => 'vendor-invoices.index',
                        'active' => ['vendor-invoices.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::ExpensesView,
                            SystemPermission::ExpensesManage,
                            SystemPermission::PurchaseOrdersView,
                            SystemPermission::PurchaseOrdersManage,
                        ],
                        'test_id' => 'nav-vendor-invoices',
                    ],
                    [
                        'label' => 'Expenses',
                        'icon' => 'wallet',
                        'route' => 'expenses.index',
                        'active' => ['expenses.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::ExpensesView,
                            SystemPermission::ExpensesManage,
                        ],
                        'test_id' => 'nav-expenses',
                    ],
                ],
            ],
            [
                'heading' => 'Reports',
                'items' => [
                    [
                        'label' => 'Reports',
                        'icon' => 'chart-bar-square',
                        'route' => 'reports.index',
                        'active' => ['reports.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [
                            SystemPermission::WorkOrdersView,
                            SystemPermission::InvoicesView,
                            SystemPermission::ExpensesView,
                            SystemPermission::InventoryView,
                        ],
                        'test_id' => 'nav-reports',
                    ],
                ],
            ],
            [
                'heading' => 'Access & Workspace',
                'items' => [
                    [
                        'label' => 'Company Profile',
                        'icon' => 'building-office',
                        'route' => 'company.settings',
                        'active' => ['company.settings*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [SystemPermission::CompanySettings],
                        'test_id' => 'nav-company-settings',
                    ],
                    [
                        'label' => 'Team & Roles',
                        'icon' => 'users',
                        'route' => 'members.index',
                        'active' => ['members.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [SystemPermission::RolesManage],
                        'test_id' => 'nav-members',
                    ],
                    [
                        'label' => 'Roles & Permissions',
                        'icon' => 'shield-check',
                        'route' => 'roles.index',
                        'active' => ['roles.*'],
                        'requires_company' => true,
                        'requires_no_company' => false,
                        'permissions' => [SystemPermission::RolesManage],
                        'test_id' => 'nav-roles',
                    ],
                ],
            ],
        ];

        $visibleGroups = [];

        foreach ($rawGroups as $group) {
            $visibleItems = [];

            foreach ($group['items'] as $item) {
                if (! $this->isItemVisible($item, $hasCompany)) {
                    continue;
                }

                $visibleItems[] = [
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'href' => route($item['route']),
                    'current' => request()->routeIs(...$item['active']),
                    'test_id' => $item['test_id'],
                ];
            }

            if ($visibleItems !== []) {
                $visibleGroups[] = [
                    'heading' => $group['heading'],
                    'items' => $visibleItems,
                ];
            }
        }

        return $visibleGroups;
    }

    /**
     * @param  array{
     *     route: string,
     *     requires_company: bool,
     *     requires_no_company: bool,
     *     permissions: list<SystemPermission>,
     * }  $item
     */
    protected function isItemVisible(array $item, bool $hasCompany): bool
    {
        if (! Route::has($item['route'])) {
            return false;
        }

        if ($item['requires_company'] && ! $hasCompany) {
            return false;
        }

        if ($item['requires_no_company'] && $hasCompany) {
            return false;
        }

        if ($item['permissions'] !== [] && ! $this->companyContext->hasAnyPermission($item['permissions'])) {
            return false;
        }

        return true;
    }
}
