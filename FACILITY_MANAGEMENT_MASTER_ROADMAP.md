# FACILITY MANAGEMENT SAAS — MASTER DEVELOPMENT ROADMAP

> **Authoritative Reference Document**
> **Stack:** Laravel 13 · PHP 8.4+ · Livewire 4 · MySQL 8.4.7 · Tailwind CSS · Flux UI · Laravel Fortify
> **Architecture:** Multi-Tenant SaaS (Shared MySQL Database with Company-Based Tenant Isolation)
> **Code Flow:** `Livewire Component → Service → Repository → Eloquent Model → MySQL`

---

## 1. ARCHITECTURAL PRINCIPLES & CONSTRAINTS

1. **Preserve Core Architecture:** Follow `Livewire Component → Service → Repository → Eloquent Model → Database` strictly, using the existing `Project` module (`app/Livewire/Projects/`, `app/Services/ProjectService.php`, `app/Repositories/ProjectRepository.php`, `app/Models/Project.php`) as the baseline coding convention.
2. **Preserve Existing Directories:** Retain and respect `app/Livewire/`, `app/Services/`, `app/Repositories/`, `app/Models/`, `app/Actions/`, and `app/Concerns/`.
3. **Database Freeze (29 Business Tables):** No new business tables or columns may be added without explicit business justification, impact analysis, and user approval.
4. **Strict Multi-Tenancy:** Every tenant-owned query, mutation, validation rule, and authorization check must derive the active `company_id` from verified authenticated membership—never from client-submitted IDs.
5. **Transaction Safety:** Multi-table writes (quotations + items, invoices + items, payments, purchase receivings + stock updates, work order materials + stock transactions) must execute inside `DB::transaction()`.
6. **Teaching & Verification Discipline:** Implement and verify **one subsection at a time**. Never mark a subsection `VERIFIED` until implementation is complete and verified via commands/tests.

---

## 2. APPROVED DATABASE SCHEMA (29 BUSINESS TABLES)

The approved MVP schema consists of exactly **29 business tables** (39 total tables in MySQL including Laravel/Fortify system tables and the reference `projects` table):

| # | Table Name | Domain |
|---:|---|---|
| 1 | `companies` | Tenant / Company |
| 2 | `users` | Authentication & Users |
| 3 | `roles` | Access Control |
| 4 | `permissions` | Access Control |
| 5 | `role_permissions` | Access Control |
| 6 | `company_memberships` | Multi-Tenancy Membership |
| 7 | `customers` | Customer CRM |
| 8 | `service_locations` | Customer Sites |
| 9 | `services` | Service Catalog |
| 10 | `assets` | Facility Equipment / Assets |
| 11 | `inventory_items` | Stock / Parts |
| 12 | `inventory_transactions` | Stock Ledger |
| 13 | `quotations` | Sales / Estimates |
| 14 | `quotation_items` | Quotation Line Items |
| 15 | `work_orders` | Field Service Operations |
| 16 | `work_order_assignments` | Technician Scheduling |
| 17 | `service_reports` | Field Completion Reports |
| 18 | `work_order_materials` | Parts Used on Work Orders |
| 19 | `invoices` | Customer Billing |
| 20 | `invoice_items` | Invoice Line Items |
| 21 | `customer_payments` | Accounts Receivable |
| 22 | `vendors` | Suppliers |
| 23 | `purchase_orders` | Procurement |
| 24 | `purchase_order_items` | Procurement Line Items |
| 25 | `purchase_receivings` | Goods Receipt |
| 26 | `purchase_receiving_items` | Goods Receipt Line Items |
| 27 | `vendor_invoices` | Accounts Payable |
| 28 | `vendor_invoice_payments` | Vendor Settlements |
| 29 | `expenses` | Operational Expenses |

*(Note: `projects` and the `Projects` module are reference implementations only and are excluded from the 29 business tables.)*

---

## 3. PRE-ROADMAP COMPLETED FOUNDATION

- **Section 6.1 — Complete Database Verification:** Verified 29 business tables + system tables (39 total), all InnoDB.
- **Section 6.2 — Create Eloquent Models:** Created Eloquent models for all 29 approved business tables.
- **Section 6.3 — Configure Eloquent Relationships:** Configured core MVP Eloquent relationships and fillable/cast definitions; additional relationships added only as required by modules.

---

## 4. COMPLETE DEVELOPMENT ROADMAP

### PHASE A — APPLICATION FOUNDATION

#### Section 6.4 — Application Architecture and Folder Structure
- **6.4.1** Review Existing Application Architecture
- **6.4.2** Define Module Development Conventions
- **6.4.3** Review Existing Actions and Concerns Directories
- **6.4.4** Establish Naming Conventions
- **6.4.5** Define Responsibilities of Livewire, Services, Repositories and Models
- **6.4.6** Establish Reusable Module Folder Conventions

#### Section 6.5 — Repository Layer
- **6.5.1** Define Repository Responsibilities
- **6.5.2** Establish Repository Dependency Injection Conventions
- **6.5.3** Establish Company-Aware Query Conventions
- **6.5.4** Establish Search, Filtering and Sorting Conventions
- **6.5.5** Establish Pagination Query Conventions

#### Section 6.6 — Service Layer
- **6.6.1** Define Service Responsibilities
- **6.6.2** Establish Service Dependency Injection
- **6.6.3** Establish CRUD Service Conventions
- **6.6.4** Establish Business Workflow Conventions
- **6.6.5** Establish Database Transaction Conventions
- **6.6.6** Establish Service-to-Repository Interaction

#### Section 6.7 — Actions and Concerns
- **6.7.1** Review Existing Actions Directory
- **6.7.2** Identify Reusable Operations
- **6.7.3** Review Existing Concerns
- **6.7.4** Establish When to Use Actions Versus Services
- **6.7.5** Avoid Unnecessary Abstractions

---

### PHASE B — AUTHENTICATION, MULTI-TENANCY AND SECURITY

#### Section 7 — Authentication Foundation
- **7.1** Review Existing Laravel Authentication
- **7.2** Review User Model Authentication Configuration
- **7.3** Verify Registration and Login Workflows
- **7.4** Configure Authenticated Application Routes
- **7.5** Review Password Reset and Session Management

#### Section 8 — Company Context Management
- **8.1** Understand Company Membership Architecture
- **8.2** Review Company and CompanyMembership Relationships
- **8.3** Define Active Company Selection
- **8.4** Implement Company Context Resolution
- **8.5** Implement Current Company Access
- **8.6** Handle Users Belonging to Multiple Companies
- **8.7** Implement Company Switching
- **8.8** Handle Users Without an Active Company

#### Section 9 — Multi-Tenant Middleware
- **9.1** Understand Laravel Middleware Execution
- **9.2** Create Company Context Middleware
- **9.3** Register Middleware
- **9.4** Configure Tenant-Aware Routes
- **9.5** Verify Company Membership Before Resolving Context
- **9.6** Handle Unauthorized Company Access
- **9.7** Test Tenant Context Across Livewire Requests

#### Section 10 — Roles and Permissions
- **10.1** Review Roles and Permissions Schema
- **10.2** Understand Role-Permission Relationships
- **10.3** Define MVP Role Structure
- **10.4** Implement Role Management
- **10.5** Implement Permission Management
- **10.6** Assign Roles to Company Memberships
- **10.7** Implement Permission Checking
- **10.8** Configure Role-Based Navigation

#### Section 11 — Policies and Access Control
- **11.1** Understand Laravel Authorization
- **11.2** Create Authorization Policies
- **11.3** Implement Company-Level Access Checks
- **11.4** Implement Record-Level Access Checks
- **11.5** Secure Livewire Actions
- **11.6** Secure Delete and Update Operations
- **11.7** Test Cross-Company Data Access Prevention

---

### PHASE C — SHARED APPLICATION INFRASTRUCTURE

#### Section 12 — Validation Strategy
- **12.1** Review Existing Livewire Validation
- **12.2** Establish Validation Rules and Messages
- **12.3** Handle Create and Update Validation
- **12.4** Implement Company-Aware Unique Validation
- **12.5** Validate Related Records
- **12.6** Implement File Validation
- **12.7** Standardize Validation Error Display

#### Section 13 — File Upload and Storage
- **13.1** Review Laravel Filesystem Configuration
- **13.2** Configure Public and Private Storage
- **13.3** Configure Livewire File Uploads
- **13.4** Implement Image Upload and Validation
- **13.5** Implement File Replacement and Deletion
- **13.6** Organize Files by Company and Module
- **13.7** Secure Private Document Access

#### Section 14 — Common UI Components
- **14.1** Establish Common Application Layouts
- **14.2** Configure Sidebar Navigation
- **14.3** Implement Reusable Page Headers
- **14.4** Implement Reusable Data Tables
- **14.5** Implement Search and Filter Interfaces
- **14.6** Implement Reusable Form Patterns
- **14.7** Implement Flux Modal Conventions
- **14.8** Implement Confirmation Dialogs
- **14.9** Implement Flash Messages and Alerts
- **14.10** Implement Loading and Empty States

#### Section 15 — Notifications, Events and Error Handling
- **15.1** Establish Application Notification Conventions
- **15.2** Implement Required Livewire Events
- **15.3** Establish Laravel Event and Listener Conventions
- **15.4** Implement Notifications for Important Workflows
- **15.5** Establish Exception Handling
- **15.6** Configure Application Logging
- **15.7** Standardize User-Facing Error Messages

---

### PHASE D — CORE BUSINESS MODULES

Each module in Section 16 follows the 15-point Module Implementation Standard:
*(1) Schema review → (2) Model/relations review → (3) Dependencies → (4) Repository → (5) Service → (6) Livewire components → (7) Blade views → (8) Validation → (9) Authorization → (10) CRUD → (11) Search/filters → (12) Pagination/sorting → (13) Business operations → (14) Tenant isolation tests → (15) Verification.*

#### Section 16 — Core Business Modules
- **16.1** Company and Membership Management (`companies`, `company_memberships`, `users`, `roles`, `permissions`, `role_permissions`)
- **16.2** Customer Management (`customers`)
- **16.3** Service Location Management (`service_locations`)
- **16.4** Service Management (`services`)
- **16.5** Asset Management (`assets`)
- **16.6** Inventory Management (`inventory_items`, `inventory_transactions`)
- **16.7** Quotation Management (`quotations`, `quotation_items`)
- **16.8** Work Order Management (`work_orders`)
- **16.9** Work Order Assignments (`work_order_assignments`)
- **16.10** Service Reports (`service_reports`)
- **16.11** Work Order Materials (`work_order_materials`)

---

### PHASE E — FINANCIAL MODULES

#### Section 17 — Invoice Management (`invoices`, `invoice_items`)
- **17.1** Invoice Repository and Service
- **17.2** Invoice Creation
- **17.3** Invoice Line Items
- **17.4** Tax and Total Calculations
- **17.5** Invoice Status Management
- **17.6** Invoice PDF Generation
- **17.7** Invoice Authorization and Tenant Isolation

#### Section 18 — Customer Payments (`customer_payments`)
- **18.1** Payment Recording
- **18.2** Payment Allocation
- **18.3** Payment History
- **18.4** Outstanding Balance Calculation
- **18.5** Payment Reconciliation

#### Section 19 — Vendor Management (`vendors`)
- **19.1** Vendor CRUD
- **19.2** Vendor Contact Management
- **19.3** Vendor Search and Filtering
- **19.4** Vendor Transaction History

#### Section 20 — Purchase Order Management (`purchase_orders`, `purchase_order_items`)
- **20.1** Purchase Order Creation
- **20.2** Purchase Order Items
- **20.3** Quantity and Price Calculations
- **20.4** Purchase Order Status
- **20.5** Purchase Order Approval Workflow Where Required

#### Section 21 — Purchase Receiving (`purchase_receivings`, `purchase_receiving_items`)
- **21.1** Purchase Receiving Creation
- **21.2** Receiving Line Items
- **21.3** Partial and Complete Receiving
- **21.4** Inventory Stock Updates
- **21.5** Receiving History

#### Section 22 — Vendor Invoices and Payments (`vendor_invoices`, `vendor_invoice_payments`)
- **22.1** Vendor Invoice Creation
- **22.2** Vendor Invoice Validation
- **22.3** Vendor Payment Recording
- **22.4** Outstanding Vendor Balance
- **22.5** Vendor Payment History

#### Section 23 — Expense Management (`expenses`)
- **23.1** Expense CRUD
- **23.2** Expense Categories
- **23.3** Expense Date and Description
- **23.4** Expense Reporting
- **23.5** Expense Authorization

---

### PHASE F — BUSINESS WORKFLOW INTEGRATION

#### Section 24 — End-to-End Business Workflows
- **24.1** Customer Onboarding
- **24.2** Asset Registration
- **24.3** Service Quotation Workflow
- **24.4** Work Order Creation
- **24.5** Technician Assignment
- **24.6** Service Completion
- **24.7** Work Order Material Consumption
- **24.8** Customer Billing
- **24.9** Customer Payment Collection
- **24.10** Purchase Order and Procurement
- **24.11** Purchase Receiving and Inventory Updates
- **24.12** Vendor Invoice and Payment
- **24.13** Expense Recording

#### Section 25 — Database Transaction Management
- **25.1** Identify Multi-Table Business Operations
- **25.2** Implement Database Transactions
- **25.3** Handle Transaction Rollbacks
- **25.4** Prevent Duplicate Inventory Updates
- **25.5** Handle Partial Purchase Receiving
- **25.6** Ensure Payment Consistency
- **25.7** Verify Concurrent Stock Operations

---

### PHASE G — DASHBOARD AND REPORTING

#### Section 26 — Dashboard
- **26.1** Dashboard Architecture
- **26.2** Customer Summary
- **26.3** Asset Summary
- **26.4** Work Order Summary
- **26.5** Technician Summary
- **26.6** Inventory Summary
- **26.7** Invoice and Outstanding Payment Summary
- **26.8** Revenue Summary
- **26.9** Recent Activities

#### Section 27 — Reporting
- **27.1** Customer Reports
- **27.2** Asset Reports
- **27.3** Work Order Reports
- **27.4** Technician Performance Reports
- **27.5** Inventory Reports
- **27.6** Purchase Reports
- **27.7** Sales and Invoice Reports
- **27.8** Payment Reports
- **27.9** Expense Reports

---

### PHASE H — TESTING, SECURITY AND DEPLOYMENT

#### Section 28 — Automated Testing
- **28.1** Configure Testing Conventions
- **28.2** Test Model Relationships
- **28.3** Test Repositories
- **28.4** Test Services
- **28.5** Test Livewire Components
- **28.6** Test CRUD Operations
- **28.7** Test Company Isolation
- **28.8** Test Permissions
- **28.9** Test Financial Calculations
- **28.10** Test Inventory Transactions
- **28.11** Test End-to-End Workflows

#### Section 29 — Security Verification
- **29.1** Authentication Security
- **29.2** Company Access Verification
- **29.3** Cross-Tenant Data Leakage Tests
- **29.4** Livewire Action Authorization
- **29.5** File Access Security
- **29.6** Input Validation
- **29.7** CSRF and Session Security
- **29.8** Sensitive Information Protection
- **29.9** Production Error Exposure Verification

#### Section 30 — Performance Optimization
- **30.1** Database Query Optimization
- **30.2** Eager Loading
- **30.3** N+1 Query Prevention
- **30.4** Database Index Verification
- **30.5** Pagination Optimization
- **30.6** Dashboard Query Optimization
- **30.7** Caching Where Appropriate
- **30.8** Queue Configuration Where Necessary

#### Section 31 — Deployment Preparation
- **31.1** Production Environment Configuration
- **31.2** Environment Variables and Secrets
- **31.3** Database Backup Strategy
- **31.4** Production Storage Configuration
- **31.5** Queue and Scheduler Configuration
- **31.6** HTTPS Configuration
- **31.7** Laravel Production Optimization
- **31.8** Logging and Monitoring
- **31.9** Deployment and Rollback Procedure
- **31.10** Final MVP Acceptance Testing

---

## 5. FINAL MVP ACCEPTANCE CRITERIA

1. Users can register and authenticate.
2. Companies can be created and managed.
3. Users can belong to authorized companies.
4. Users can switch between companies where permitted.
5. Tenant data isolation is enforced.
6. Roles and permissions work correctly.
7. Customers can be managed.
8. Service locations can be managed.
9. Services can be managed.
10. Assets can be managed.
11. Inventory can be managed.
12. Quotations can be created and managed.
13. Work orders can be created and managed.
14. Technicians can be assigned.
15. Service reports can be recorded.
16. Work order materials can be recorded.
17. Invoices can be generated.
18. Customer payments can be recorded.
19. Vendors can be managed.
20. Purchase orders can be managed.
21. Purchase receiving updates inventory correctly.
22. Vendor invoices and payments can be managed.
23. Expenses can be recorded.
24. Dashboard and essential reports work.
25. Important business operations use proper transactions.
26. Automated tests cover critical business functionality.
27. Cross-company data leakage tests pass.
28. Production deployment is documented and verified.
