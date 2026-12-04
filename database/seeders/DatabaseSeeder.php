<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\CustomerPayment;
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
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Standard MVP Roles
        $rolesData = [
            ['name' => 'Owner', 'slug' => 'owner'],
            ['name' => 'Admin', 'slug' => 'admin'],
            ['name' => 'Manager', 'slug' => 'manager'],
            ['name' => 'Technician', 'slug' => 'technician'],
        ];

        $roles = [];
        foreach ($rolesData as $roleData) {
            $roles[$roleData['slug']] = Role::firstOrCreate(
                ['slug' => $roleData['slug']],
                ['name' => $roleData['name']]
            );
        }

        // Standard MVP Permissions
        $permissionsData = [
            // Users & Access
            ['name' => 'View Users', 'slug' => 'users.view'],
            ['name' => 'Create Users', 'slug' => 'users.create'],
            ['name' => 'Edit Users', 'slug' => 'users.edit'],
            ['name' => 'Delete Users', 'slug' => 'users.delete'],
            ['name' => 'Manage Roles & Permissions', 'slug' => 'roles.manage'],

            // Customers & Locations
            ['name' => 'View Customers', 'slug' => 'customers.view'],
            ['name' => 'Manage Customers', 'slug' => 'customers.manage'],

            // Services
            ['name' => 'View Services', 'slug' => 'services.view'],
            ['name' => 'Manage Services', 'slug' => 'services.manage'],

            // Work Orders & Reports
            ['name' => 'View Work Orders', 'slug' => 'work_orders.view'],
            ['name' => 'Create Work Orders', 'slug' => 'work_orders.create'],
            ['name' => 'Edit Work Orders', 'slug' => 'work_orders.edit'],
            ['name' => 'Delete Work Orders', 'slug' => 'work_orders.delete'],
            ['name' => 'Assign Work Orders', 'slug' => 'work_orders.assign'],
            ['name' => 'View Service Reports', 'slug' => 'service_reports.view'],
            ['name' => 'Create Service Reports', 'slug' => 'service_reports.create'],

            // Assets
            ['name' => 'View Assets', 'slug' => 'assets.view'],
            ['name' => 'Manage Assets', 'slug' => 'assets.manage'],

            // Inventory
            ['name' => 'View Inventory', 'slug' => 'inventory.view'],
            ['name' => 'Manage Inventory', 'slug' => 'inventory.manage'],

            // Billing & Payments
            ['name' => 'View Quotations', 'slug' => 'quotations.view'],
            ['name' => 'Manage Quotations', 'slug' => 'quotations.manage'],
            ['name' => 'View Invoices', 'slug' => 'invoices.view'],
            ['name' => 'Manage Invoices', 'slug' => 'invoices.manage'],
            ['name' => 'View Payments', 'slug' => 'payments.view'],
            ['name' => 'Record Payments', 'slug' => 'payments.record'],

            // Vendors & Purchasing
            ['name' => 'View Vendors', 'slug' => 'vendors.view'],
            ['name' => 'Manage Vendors', 'slug' => 'vendors.manage'],
            ['name' => 'View Purchase Orders', 'slug' => 'purchase_orders.view'],
            ['name' => 'Manage Purchase Orders', 'slug' => 'purchase_orders.manage'],

            // Expenses & Settings
            ['name' => 'View Expenses', 'slug' => 'expenses.view'],
            ['name' => 'Manage Expenses', 'slug' => 'expenses.manage'],
            ['name' => 'Manage Company Settings', 'slug' => 'company.settings'],
        ];

        $permissions = [];
        foreach ($permissionsData as $permData) {
            $permissions[$permData['slug']] = Permission::firstOrCreate(
                ['slug' => $permData['slug']],
                ['name' => $permData['name']]
            );
        }

        // Role-Permission Mappings
        $allPermissionIds = collect($permissions)->pluck('id')->all();

        // 1. Owner - All permissions
        $roles['owner']->permissions()->sync($allPermissionIds);

        // 2. Admin - All permissions
        $roles['admin']->permissions()->sync($allPermissionIds);

        // 3. Manager - Operational permissions
        $managerSlugs = [
            'users.view',
            'customers.view', 'customers.manage',
            'services.view', 'services.manage',
            'work_orders.view', 'work_orders.create', 'work_orders.edit', 'work_orders.assign',
            'service_reports.view', 'service_reports.create',
            'assets.view', 'assets.manage',
            'inventory.view', 'inventory.manage',
            'quotations.view', 'quotations.manage',
            'invoices.view', 'invoices.manage',
            'payments.view', 'payments.record',
            'vendors.view', 'purchase_orders.view', 'purchase_orders.manage',
            'expenses.view', 'expenses.manage',
        ];
        $managerIds = collect($permissions)
            ->filter(fn ($p, $slug) => in_array($slug, $managerSlugs))
            ->pluck('id')
            ->all();
        $roles['manager']->permissions()->sync($managerIds);

        // 4. Technician - Field operation permissions
        $technicianSlugs = [
            'work_orders.view',
            'work_orders.edit',
            'service_reports.view',
            'service_reports.create',
            'assets.view',
            'inventory.view',
        ];
        $technicianIds = collect($permissions)
            ->filter(fn ($p, $slug) => in_array($slug, $technicianSlugs))
            ->pluck('id')
            ->all();
        $roles['technician']->permissions()->sync($technicianIds);

        // Demo Company
        $company = Company::firstOrCreate(
            ['email' => 'info@acmefacility.com'],
            [
                'name' => 'Acme Facility Services',
                'phone' => '+1-555-0100',
                'address' => '100 Service Boulevard, Suite 400',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'status' => 'active',
            ]
        );

        // Demo User
        $user = User::firstOrCreate(
            ['email' => 'admin@acmefacility.com'],
            [
                'name' => 'Demo Admin',
                'password' => 'password',
                'phone' => '+1-555-0101',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        // Demo Company Membership
        CompanyMembership::firstOrCreate(
            [
                'company_id' => $company->id,
                'user_id' => $user->id,
            ],
            [
                'role_id' => $roles['owner']->id,
                'status' => 'active',
            ]
        );

        // Demo Technician User
        $technicianUser = User::firstOrCreate(
            ['email' => 'dave.technician@acmefacility.com'],
            [
                'name' => 'Dave Miller',
                'password' => 'password',
                'phone' => '+1-555-0102',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        CompanyMembership::firstOrCreate(
            [
                'company_id' => $company->id,
                'user_id' => $technicianUser->id,
            ],
            [
                'role_id' => $roles['technician']->id,
                'status' => 'active',
            ]
        );

        // Demo Customers & Service Locations
        $customer1 = Customer::firstOrCreate(
            [
                'company_id' => $company->id,
                'email' => 'facilities@metroplexhealth.org',
            ],
            [
                'name' => 'Metroplex Health Center',
                'phone' => '+1-512-555-0180',
                'address' => '7400 North Medical Center Dr',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'status' => 'active',
                'notes' => 'Requires 24/7 HVAC and electrical emergency service.',
            ]
        );

        $locationHospital = ServiceLocation::firstOrCreate(
            [
                'company_id' => $company->id,
                'customer_id' => $customer1->id,
                'name' => 'Main Hospital Campus',
            ],
            [
                'address' => '7400 North Medical Center Dr, Building A',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'postal_code' => '78705',
                'contact_name' => 'Sarah Jenkins (Facilities Director)',
                'contact_phone' => '+1-512-555-0181',
                'status' => 'active',
            ]
        );

        $locationDiagnostic = ServiceLocation::firstOrCreate(
            [
                'company_id' => $company->id,
                'customer_id' => $customer1->id,
                'name' => 'Outpatient Diagnostic Center',
            ],
            [
                'address' => '7402 North Medical Center Dr, Suite 150',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'postal_code' => '78705',
                'contact_name' => 'Marcus Vance (Clinic Coordinator)',
                'contact_phone' => '+1-512-555-0182',
                'status' => 'active',
            ]
        );

        $customer2 = Customer::firstOrCreate(
            [
                'company_id' => $company->id,
                'email' => 'operations@horizontech.io',
            ],
            [
                'name' => 'Horizon Tech Offices',
                'phone' => '+1-512-555-0190',
                'address' => '350 Silicon Valley Blvd, 4th Floor',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'status' => 'active',
                'notes' => 'Monthly preventive maintenance contract for servers, fire suppression and air conditioning.',
            ]
        );

        $locationHorizonHQ = ServiceLocation::firstOrCreate(
            [
                'company_id' => $company->id,
                'customer_id' => $customer2->id,
                'name' => 'Austin Headquarters',
            ],
            [
                'address' => '350 Silicon Valley Blvd, 4th Floor',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'postal_code' => '78701',
                'contact_name' => 'Elena Rostova (Office Manager)',
                'contact_phone' => '+1-512-555-0191',
                'status' => 'active',
            ]
        );

        // Demo Services
        $services = [
            [
                'name' => 'HVAC Preventive Maintenance',
                'description' => 'Comprehensive inspection, filter replacement, coil cleaning, and performance testing for heating, ventilation, and air conditioning systems.',
                'default_rate' => 150.00,
                'status' => 'active',
            ],
            [
                'name' => 'Commercial Electrical Inspection',
                'description' => 'Distribution board testing, thermal imaging of panels, emergency lighting verification, and load balancing diagnostics.',
                'default_rate' => 175.00,
                'status' => 'active',
            ],
            [
                'name' => 'Commercial Plumbing & Drain Service',
                'description' => 'Backflow prevention testing, pressure line leak inspection, drain clearing, and pump station maintenance.',
                'default_rate' => 120.00,
                'status' => 'active',
            ],
            [
                'name' => 'Fire Suppression System Inspection',
                'description' => 'Quarterly inspection and certification of fire alarms, smoke detectors, sprinkler heads, and fire extinguisher readiness.',
                'default_rate' => 200.00,
                'status' => 'active',
            ],
            [
                'name' => 'BMS Calibration & Sensor Tuning',
                'description' => 'Building management system diagnostics, sensor recalibration, thermostat scheduling, and energy optimization.',
                'default_rate' => 190.00,
                'status' => 'active',
            ],
        ];

        $createdServices = [];
        foreach ($services as $serviceData) {
            $createdServices[$serviceData['name']] = Service::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'name' => $serviceData['name'],
                ],
                [
                    'description' => $serviceData['description'],
                    'default_rate' => $serviceData['default_rate'],
                    'status' => $serviceData['status'],
                ]
            );
        }

        // Demo Assets
        $assets = [
            [
                'customer_id' => $customer1->id,
                'service_location_id' => $locationHospital->id,
                'name' => 'Carrier AquaForce 30XA Chiller',
                'asset_code' => 'AST-HVAC-001',
                'asset_type' => 'HVAC',
                'manufacturer' => 'Carrier',
                'model' => 'AquaForce 30XA-262',
                'serial_number' => 'CAR-2023-88219',
                'installation_date' => '2023-04-15',
                'status' => 'active',
                'notes' => 'Primary central chiller cooling Building A ICU and surgical suites.',
            ],
            [
                'customer_id' => $customer1->id,
                'service_location_id' => $locationHospital->id,
                'name' => 'Kohler 500kW Diesel Generator',
                'asset_code' => 'AST-ELEC-002',
                'asset_type' => 'Electrical',
                'manufacturer' => 'Kohler Power',
                'model' => '500REOZJ',
                'serial_number' => 'KOH-2022-44102',
                'installation_date' => '2022-09-10',
                'status' => 'active',
                'notes' => 'Emergency backup power generator with automatic transfer switch (ATS).',
            ],
            [
                'customer_id' => $customer1->id,
                'service_location_id' => $locationDiagnostic->id,
                'name' => 'Trane IntelliPak Rooftop Unit',
                'asset_code' => 'AST-HVAC-003',
                'asset_type' => 'HVAC',
                'manufacturer' => 'Trane',
                'model' => 'SEHK-060',
                'serial_number' => 'TRN-2024-11093',
                'installation_date' => '2024-01-20',
                'status' => 'active',
                'notes' => 'Rooftop packaged unit dedicated to diagnostic imaging rooms.',
            ],
            [
                'customer_id' => $customer2->id,
                'service_location_id' => $locationHorizonHQ->id,
                'name' => 'Liebert CRV Precision Air Conditioner',
                'asset_code' => 'AST-CRAC-004',
                'asset_type' => 'Data Center Cooling',
                'manufacturer' => 'Vertiv / Liebert',
                'model' => 'CR020RA',
                'serial_number' => 'VRT-2023-67124',
                'installation_date' => '2023-11-05',
                'status' => 'active',
                'notes' => 'Server room precision cooling unit with EC fans and humidity control.',
            ],
            [
                'customer_id' => $customer2->id,
                'service_location_id' => $locationHorizonHQ->id,
                'name' => 'Eaton 93PM 100kVA Modular UPS',
                'asset_code' => 'AST-UPS-005',
                'asset_type' => 'Backup Power',
                'manufacturer' => 'Eaton',
                'model' => '93PM-100',
                'serial_number' => 'EAT-2023-99381',
                'installation_date' => '2023-11-05',
                'status' => 'active',
                'notes' => 'Three-phase double-conversion online UPS supplying uninterrupted power to server racks.',
            ],
        ];

        $createdAssets = [];
        foreach ($assets as $assetData) {
            $createdAssets[$assetData['asset_code']] = Asset::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'asset_code' => $assetData['asset_code'],
                ],
                [
                    'customer_id' => $assetData['customer_id'],
                    'service_location_id' => $assetData['service_location_id'],
                    'name' => $assetData['name'],
                    'asset_type' => $assetData['asset_type'],
                    'manufacturer' => $assetData['manufacturer'],
                    'model' => $assetData['model'],
                    'serial_number' => $assetData['serial_number'],
                    'installation_date' => $assetData['installation_date'],
                    'status' => $assetData['status'],
                    'notes' => $assetData['notes'],
                ]
            );
        }

        // Demo Inventory Items
        $inventoryItems = [
            [
                'name' => 'MERV 13 Pleated Air Filter (24x24x2)',
                'sku' => 'INV-FLT-001',
                'unit' => 'piece',
                'current_quantity' => 120.000,
                'minimum_quantity' => 25.000,
                'unit_cost' => 14.50,
                'status' => 'active',
            ],
            [
                'name' => 'R-410A Refrigerant Cylinder (25 lb)',
                'sku' => 'INV-GAS-002',
                'unit' => 'cylinder',
                'current_quantity' => 15.000,
                'minimum_quantity' => 5.000,
                'unit_cost' => 210.00,
                'status' => 'active',
            ],
            [
                'name' => 'Schneider 3-Pole 30A Contactor (24V Coil)',
                'sku' => 'INV-ELE-003',
                'unit' => 'piece',
                'current_quantity' => 40.000,
                'minimum_quantity' => 10.000,
                'unit_cost' => 32.00,
                'status' => 'active',
            ],
            [
                'name' => 'Square D 20A Single Pole Circuit Breaker (QO120)',
                'sku' => 'INV-ELE-004',
                'unit' => 'piece',
                'current_quantity' => 75.000,
                'minimum_quantity' => 20.000,
                'unit_cost' => 9.75,
                'status' => 'active',
            ],
            [
                'name' => 'Heavy Duty Ball Valve 1-inch Brass (Lead-Free)',
                'sku' => 'INV-PLM-005',
                'unit' => 'piece',
                'current_quantity' => 50.000,
                'minimum_quantity' => 15.000,
                'unit_cost' => 18.25,
                'status' => 'active',
            ],
            [
                'name' => 'LED Driver 40W 120-277V Dimmable',
                'sku' => 'INV-LGT-006',
                'unit' => 'piece',
                'current_quantity' => 30.000,
                'minimum_quantity' => 8.000,
                'unit_cost' => 24.00,
                'status' => 'active',
            ],
        ];

        $createdInventoryItems = [];
        foreach ($inventoryItems as $itemData) {
            $createdInventoryItems[$itemData['sku']] = InventoryItem::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'sku' => $itemData['sku'],
                ],
                [
                    'name' => $itemData['name'],
                    'unit' => $itemData['unit'],
                    'current_quantity' => $itemData['current_quantity'],
                    'minimum_quantity' => $itemData['minimum_quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'status' => $itemData['status'],
                ]
            );
        }

        // Demo Inventory Transactions
        $transactions = [
            [
                'inventory_item_id' => $createdInventoryItems['INV-FLT-001']->id,
                'type' => 'opening_balance',
                'quantity' => 120.000,
                'unit_cost' => 14.50,
                'reference_type' => null,
                'reference_id' => null,
                'transaction_date' => '2026-11-20 09:00:00',
                'notes' => 'Initial warehouse stock setup for Austin central warehouse.',
            ],
            [
                'inventory_item_id' => $createdInventoryItems['INV-GAS-002']->id,
                'type' => 'purchase_receipt',
                'quantity' => 15.000,
                'unit_cost' => 210.00,
                'reference_type' => null,
                'reference_id' => null,
                'transaction_date' => '2026-11-22 14:30:00',
                'notes' => 'Received stock batch from regional HVAC distributor.',
            ],
            [
                'inventory_item_id' => $createdInventoryItems['INV-ELE-003']->id,
                'type' => 'adjustment',
                'quantity' => 40.000,
                'unit_cost' => 32.00,
                'reference_type' => null,
                'reference_id' => null,
                'transaction_date' => '2026-11-24 11:15:00',
                'notes' => 'Initial physical inventory count reconciliation.',
            ],
        ];

        foreach ($transactions as $txData) {
            InventoryTransaction::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'inventory_item_id' => $txData['inventory_item_id'],
                    'type' => $txData['type'],
                    'transaction_date' => $txData['transaction_date'],
                ],
                [
                    'quantity' => $txData['quantity'],
                    'unit_cost' => $txData['unit_cost'],
                    'reference_type' => $txData['reference_type'],
                    'reference_id' => $txData['reference_id'],
                    'notes' => $txData['notes'],
                ]
            );
        }

        // Demo Quotation
        $quotation = Quotation::firstOrCreate(
            [
                'company_id' => $company->id,
                'quotation_number' => 'QT-2026-0001',
            ],
            [
                'customer_id' => $customer1->id,
                'service_location_id' => $locationHospital->id,
                'created_by_user_id' => $user->id,
                'quotation_date' => '2026-11-25',
                'valid_until' => '2026-12-25',
                'status' => 'sent',
                'subtotal' => 1175.00,
                'discount_amount' => 25.00,
                'tax_amount' => 92.00,
                'total_amount' => 1242.00,
                'notes' => 'Annual Facility HVAC, Electrical, and Fire Suppression Maintenance Package with quarterly checkups.',
            ]
        );

        // Demo Quotation Items
        $quotationItems = [
            [
                'service_id' => $createdServices['HVAC Preventive Maintenance']->id,
                'description' => 'Quarterly HVAC System Inspection, Filter Replacement, and Performance Tuning for Building A',
                'quantity' => 4.000,
                'unit_price' => 150.00,
                'tax_rate' => 8.00,
                'discount_amount' => 0.00,
                'line_total' => 600.00,
            ],
            [
                'service_id' => $createdServices['Fire Suppression System Inspection']->id,
                'description' => 'Semi-Annual Fire Alarm and Suppression System Inspection & Certification',
                'quantity' => 2.000,
                'unit_price' => 200.00,
                'tax_rate' => 8.00,
                'discount_amount' => 0.00,
                'line_total' => 400.00,
            ],
            [
                'service_id' => $createdServices['Commercial Electrical Inspection']->id,
                'description' => 'Comprehensive Electrical Panel Thermal Imaging and Load Diagnostic',
                'quantity' => 1.000,
                'unit_price' => 175.00,
                'tax_rate' => 8.00,
                'discount_amount' => 25.00,
                'line_total' => 150.00,
            ],
        ];

        foreach ($quotationItems as $item) {
            QuotationItem::firstOrCreate(
                [
                    'quotation_id' => $quotation->id,
                    'service_id' => $item['service_id'],
                    'description' => $item['description'],
                ],
                [
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $item['tax_rate'],
                    'discount_amount' => $item['discount_amount'],
                    'line_total' => $item['line_total'],
                ]
            );
        }

        // Demo Work Order
        $workOrder = WorkOrder::firstOrCreate(
            [
                'company_id' => $company->id,
                'title' => 'Q4 Routine Chiller & HVAC Maintenance - Building A',
            ],
            [
                'customer_id' => $customer1->id,
                'service_location_id' => $locationHospital->id,
                'service_id' => $createdServices['HVAC Preventive Maintenance']->id,
                'quotation_id' => $quotation->id,
                'asset_id' => $createdAssets['AST-HVAC-001']->id,
                'created_by_user_id' => $user->id,
                'description' => 'Perform quarterly preventive maintenance on the Carrier AquaForce central chiller. Inspect compressor stages, check refrigerant pressure, replace air intake filters, and test safety shutoffs.',
                'priority' => 'high',
                'status' => 'in_progress',
                'scheduled_start' => '2026-11-29 08:30:00',
                'scheduled_end' => '2026-11-29 14:30:00',
                'completed_at' => null,
            ]
        );

        // Demo Work Order Assignment
        WorkOrderAssignment::firstOrCreate(
            [
                'company_id' => $company->id,
                'work_order_id' => $workOrder->id,
                'user_id' => $technicianUser->id,
            ],
            [
                'scheduled_start' => '2026-11-29 08:30:00',
                'scheduled_end' => '2026-11-29 14:30:00',
                'status' => 'assigned',
                'notes' => 'Lead HVAC technician assigned with refrigerant handling certification.',
            ]
        );

        // Demo Work Order Material
        WorkOrderMaterial::firstOrCreate(
            [
                'company_id' => $company->id,
                'work_order_id' => $workOrder->id,
                'inventory_item_id' => $createdInventoryItems['INV-FLT-001']->id,
            ],
            [
                'quantity' => 4.000,
                'unit_cost' => 14.50,
                'notes' => 'Replaced 4 primary air intake filters on chiller unit.',
            ]
        );

        // Demo Service Report
        ServiceReport::firstOrCreate(
            [
                'company_id' => $company->id,
                'work_order_id' => $workOrder->id,
            ],
            [
                'created_by_user_id' => $technicianUser->id,
                'report_date' => '2026-11-29',
                'description' => 'Completed Q4 preventive maintenance inspection on Carrier AquaForce Chiller (AST-HVAC-001).',
                'findings' => 'All compressor stages operating within nominal pressure parameters (suction: 118 PSI, discharge: 345 PSI). Condenser coils showed light dust accumulation. Air intake filters were heavily clogged and needed immediate replacement. Electrical terminal connections checked and tightened.',
                'work_performed' => "1. Inspected refrigerant levels and verified zero leakage with electronic halogen detector.\n2. Replaced 4 primary MERV 13 air intake filters (INV-FLT-001).\n3. Power washed condenser fins and sanitized condensate drain pan.\n4. Tested automated high/low pressure cut-off safety switches.\n5. Calibrated digital thermostat controls.",
                'recommendations' => 'Schedule condenser fan motor bearing lubrication during Q1 2027 maintenance cycle. Recommend keeping two backup filter sets on-site.',
                'status' => 'submitted',
            ]
        );

        // Demo Invoice
        $invoice = Invoice::firstOrCreate(
            [
                'company_id' => $company->id,
                'invoice_number' => 'INV-2026-0001',
            ],
            [
                'customer_id' => $customer1->id,
                'work_order_id' => $workOrder->id,
                'quotation_id' => $quotation->id,
                'invoice_date' => '2026-11-29',
                'due_date' => '2026-12-29',
                'status' => 'sent',
                'subtotal' => 250.00,
                'discount_amount' => 0.00,
                'tax_amount' => 20.00,
                'total_amount' => 270.00,
                'notes' => 'Invoice for Q4 routine chiller maintenance. Payment due within 30 days.',
            ]
        );

        // Demo Invoice Items
        $invoiceItems = [
            [
                'service_id' => $createdServices['HVAC Preventive Maintenance']->id,
                'description' => 'Labor & Inspection: Q4 Routine Chiller & HVAC Maintenance on Carrier AquaForce Chiller (AST-HVAC-001)',
                'quantity' => 1.000,
                'unit_price' => 150.00,
                'tax_rate' => 8.00,
                'discount_amount' => 0.00,
                'line_total' => 150.00,
            ],
            [
                'service_id' => null,
                'description' => 'Materials: 4x MERV 13 Pleated Air Filters (24x24x2) Replacement',
                'quantity' => 4.000,
                'unit_price' => 25.00,
                'tax_rate' => 8.00,
                'discount_amount' => 0.00,
                'line_total' => 100.00,
            ],
        ];

        foreach ($invoiceItems as $item) {
            InvoiceItem::firstOrCreate(
                [
                    'invoice_id' => $invoice->id,
                    'description' => $item['description'],
                ],
                [
                    'service_id' => $item['service_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $item['tax_rate'],
                    'discount_amount' => $item['discount_amount'],
                    'line_total' => $item['line_total'],
                ]
            );
        }

        // Demo Customer Payment
        $customerPayment = CustomerPayment::firstOrCreate(
            [
                'company_id' => $company->id,
                'invoice_id' => $invoice->id,
                'reference' => 'TXN-ACH-892174',
            ],
            [
                'customer_id' => $customer1->id,
                'payment_date' => '2026-11-30',
                'amount' => 270.00,
                'payment_method' => 'bank_transfer',
                'notes' => 'Full payment received via ACH wire transfer for Invoice INV-2026-0001.',
            ]
        );

        // Update invoice status to reflect received payment
        $invoice->update(['status' => 'paid']);

        // Demo Vendors
        $vendors = [
            [
                'name' => 'Lone Star HVAC & Refrigeration Wholesale',
                'email' => 'orders@lonestarhvac.com',
                'phone' => '+1-512-555-0320',
                'address' => '8800 Metric Blvd, Industrial Park Suite 100',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'tax_number' => 'TX-VND-77192',
                'status' => 'active',
                'notes' => 'Primary regional vendor for Carrier, Trane OEM parts, and R-410A refrigerants. Net 30 terms.',
            ],
            [
                'name' => 'Apex Electrical & Automation Supplies',
                'email' => 'sales@apexelectrical.com',
                'phone' => '+1-512-555-0340',
                'address' => '1420 Rutland Dr, Bldg 5',
                'city' => 'Austin',
                'state' => 'Texas',
                'country' => 'United States',
                'tax_number' => 'TX-VND-88401',
                'status' => 'active',
                'notes' => 'Certified Schneider Electric and Square D distributor. Contactors, breakers, panels, and motor starters.',
            ],
        ];

        $createdVendors = [];
        foreach ($vendors as $vendorData) {
            $createdVendors[$vendorData['name']] = Vendor::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'name' => $vendorData['name'],
                ],
                [
                    'email' => $vendorData['email'],
                    'phone' => $vendorData['phone'],
                    'address' => $vendorData['address'],
                    'city' => $vendorData['city'],
                    'state' => $vendorData['state'],
                    'country' => $vendorData['country'],
                    'tax_number' => $vendorData['tax_number'],
                    'status' => $vendorData['status'],
                    'notes' => $vendorData['notes'],
                ]
            );
        }

        // Demo Purchase Order
        $purchaseOrder = PurchaseOrder::firstOrCreate(
            [
                'company_id' => $company->id,
                'po_number' => 'PO-2026-0001',
            ],
            [
                'vendor_id' => $createdVendors['Lone Star HVAC & Refrigeration Wholesale']->id,
                'created_by_user_id' => $user->id,
                'order_date' => '2026-11-20',
                'expected_date' => '2026-11-25',
                'status' => 'received',
                'subtotal' => 1775.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 1775.00,
                'notes' => 'Replenishment stock order for Austin warehouse: MERV 13 filters and R-410A refrigerant.',
            ]
        );

        // Demo Purchase Order Items
        $poItem1 = PurchaseOrderItem::firstOrCreate(
            [
                'purchase_order_id' => $purchaseOrder->id,
                'inventory_item_id' => $createdInventoryItems['INV-FLT-001']->id,
            ],
            [
                'description' => 'MERV 13 Pleated Air Filter (24x24x2) - Case of 50',
                'quantity' => 50.000,
                'unit_price' => 14.50,
                'tax_rate' => 0.00,
                'line_total' => 725.00,
            ]
        );

        $poItem2 = PurchaseOrderItem::firstOrCreate(
            [
                'purchase_order_id' => $purchaseOrder->id,
                'inventory_item_id' => $createdInventoryItems['INV-GAS-002']->id,
            ],
            [
                'description' => 'R-410A Refrigerant Cylinder (25 lb) - Factory Sealed',
                'quantity' => 5.000,
                'unit_price' => 210.00,
                'tax_rate' => 0.00,
                'line_total' => 1050.00,
            ]
        );

        // Demo Purchase Receiving
        $receiving = PurchaseReceiving::firstOrCreate(
            [
                'company_id' => $company->id,
                'receiving_number' => 'RCV-2026-0001',
            ],
            [
                'purchase_order_id' => $purchaseOrder->id,
                'received_by_user_id' => $technicianUser->id,
                'received_date' => '2026-11-22',
                'status' => 'received',
                'notes' => 'All items received in undamaged condition at Austin facility loading dock.',
            ]
        );

        PurchaseReceivingItem::firstOrCreate(
            [
                'purchase_receiving_id' => $receiving->id,
                'purchase_order_item_id' => $poItem1->id,
            ],
            [
                'inventory_item_id' => $createdInventoryItems['INV-FLT-001']->id,
                'quantity_received' => 50.000,
                'unit_cost' => 14.50,
                'notes' => '50 filters checked and placed on Rack A-12.',
            ]
        );

        PurchaseReceivingItem::firstOrCreate(
            [
                'purchase_receiving_id' => $receiving->id,
                'purchase_order_item_id' => $poItem2->id,
            ],
            [
                'inventory_item_id' => $createdInventoryItems['INV-GAS-002']->id,
                'quantity_received' => 5.000,
                'unit_cost' => 210.00,
                'notes' => '5 cylinders verified and locked in hazardous materials cage.',
            ]
        );

        // Demo Vendor Invoice
        $vendorInvoice = VendorInvoice::firstOrCreate(
            [
                'company_id' => $company->id,
                'invoice_number' => 'V-INV-99412',
            ],
            [
                'vendor_id' => $createdVendors['Lone Star HVAC & Refrigeration Wholesale']->id,
                'purchase_order_id' => $purchaseOrder->id,
                'invoice_date' => '2026-11-22',
                'due_date' => '2026-12-22',
                'status' => 'paid',
                'subtotal' => 1775.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 1775.00,
                'notes' => 'Vendor invoice matching PO-2026-0001. Net 30 terms.',
            ]
        );

        // Demo Vendor Invoice Payment
        VendorInvoicePayment::firstOrCreate(
            [
                'company_id' => $company->id,
                'vendor_invoice_id' => $vendorInvoice->id,
                'reference' => 'ACH-VND-551029',
            ],
            [
                'payment_date' => '2026-11-28',
                'amount' => 1775.00,
                'payment_method' => 'bank_transfer',
                'notes' => 'Vendor payment processed via corporate banking ACH.',
            ]
        );
    }
}
