# FACILITY MANAGEMENT SAAS — DEVELOPMENT PROGRESS TRACKER

> **Last Updated:** 2026-12-19
> **Current Phase:** PHASE D — CORE BUSINESS MODULES
> **Current Section:** Section 16 — Core Business Modules
> **Current Subsection:** **16.1 — Company and Membership Management**
> **Next Pending Subsection:** **16.2 — Customer Management**
> **Status Legend:** `NOT STARTED` · `IN PROGRESS` · `IMPLEMENTED` · `VERIFIED` · `BLOCKED`

---

## 1. EXECUTIVE SUMMARY

| Phase | Sections | Status |
|---|---|---|
| Pre-Roadmap Database & Models | 6.1, 6.2, 6.3 | **VERIFIED** |
| **Phase A** — Application Foundation | 6.4 – 6.7 | **VERIFIED** |
| **Phase B** — Authentication, Multi-Tenancy & Security | 7 – 11 | **VERIFIED** *(All Sections 7–11 verified)* |
| **Phase C** — Shared Application Infrastructure | 12 – 15 | **VERIFIED** *(All Sections 12–15 verified)* |
| **Phase D** — Core Business Modules | 16.1 – 16.11 | **IN PROGRESS** *(Active: 16.1)* |
| **Phase E** — Financial Modules | 17 – 23 | `NOT STARTED` |
| **Phase F** — Business Workflow Integration | 24 – 25 | `NOT STARTED` |
| **Phase G** — Dashboard and Reporting | 26 – 27 | `NOT STARTED` |
| **Phase H** — Testing, Security and Deployment | 28 – 31 | `NOT STARTED` |

---

## 2. COMPLETED SECTIONS

### Section 6.1 — Complete Database Verification — `VERIFIED`
- **Summary:** Approved database structure verified with all 29 business tables and system tables (39 total tables, InnoDB engine).
- **Migrations Directory:** `database/migrations/` (35 migration files).
- **Notes:** Sample data seeding added in `database/seeders/DatabaseSeeder.php` for companies, users, roles, permissions, customers, service locations, services, assets, inventory items/transactions, quotations, work orders, service reports, invoices, customer payments, vendors, purchase orders, receivings, and vendor invoices/payments.

### Section 6.2 — Create Eloquent Models — `VERIFIED`
- **Summary:** All 29 business models created in `app/Models/`:
  - `Company`, `User`, `Role`, `Permission`, `RolePermission`, `CompanyMembership`
  - `Customer`, `ServiceLocation`, `Service`, `Asset`
  - `InventoryItem`, `InventoryTransaction`
  - `Quotation`, `QuotationItem`
  - `WorkOrder`, `WorkOrderAssignment`, `ServiceReport`, `WorkOrderMaterial`
  - `Invoice`, `InvoiceItem`, `CustomerPayment`
  - `Vendor`, `PurchaseOrder`, `PurchaseOrderItem`, `PurchaseReceiving`, `PurchaseReceivingItem`, `VendorInvoice`, `VendorInvoicePayment`, `Expense`
  - *(Reference only: `Project`)*

### Section 6.3 — Configure Eloquent Relationships — `VERIFIED`
- **Summary:** Core MVP Eloquent relationships (`BelongsTo`, `HasMany`, `BelongsToMany`, `MorphTo`), `$fillable` arrays, and `casts()` configured across models.
- **Architectural Rule:** Additional relationships will be added only when required by actual business modules.

---

## 3. ARCHITECTURAL DECISIONS & CONVENTIONS LOG

1. **Architecture Pattern:** Strictly follow `Livewire Component → Service → Repository → Eloquent Model → MySQL`, modeled after the existing `Projects` reference module (`app/Livewire/Projects/Index.php`, `app/Livewire/Projects/FormModal.php`, `app/Services/ProjectService.php`, `app/Repositories/ProjectRepository.php`, `app/Models/Project.php`).
2. **Existing Directories Preserved:** Keep `app/Actions/`, `app/Concerns/`, `app/Services/`, `app/Repositories/`, `app/Livewire/`, and `app/Models/` intact.
3. **Database Freeze:** Do not add tables or columns beyond the approved 29 business tables without formal approval.
4. **UI Stack:** Tailwind CSS + Flux UI (`flux:sidebar`, `flux:modal`, `flux:toast`, `flux:button`, etc.) with Livewire 4 (`#[Url]`, `#[On]`, `WithPagination`, `WithFileUploads`).
5. **Quality Tooling Available in `composer.json`:** `laravel/pint` (`pint.json` using `"preset": "laravel"`), `larastan/larastan` (`phpstan.neon` configured at **Level 7** across `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/`), and `pestphp/pest` (`php artisan test` with SQLite `:memory:`).
6. **Module Development Conventions (6.4.2):**
   - **Standard 4-Layer Slice per Business Module:** Route (`routes/web.php`) → Livewire Component (`app/Livewire/<PluralModule>/Index.php` & `FormModal.php`) → Service (`app/Services/<Singular>Service.php`) → Repository (`app/Repositories/<Singular>Repository.php`) → Eloquent Model (`app/Models/<Singular>.php`).
   - **Tenant-Safe Execution Order:** Every module enforces verified active `company_id` resolution, authorization check (`Policy` / permission check), company-scoped validation, and `DB::transaction()` for multi-table writes.
   - **Code Quality & Typing Gate:** All new code uses strict PHP 8.4+ parameter/return type hints (`array<string, mixed>`, Eloquent `Builder<Model>`, `LengthAwarePaginator`) to pass `phpstan` Level 7 and `pint --test`.
   - **Test Gate:** Every business module ships with Feature/Livewire tests covering CRUD, search/filter/sort/pagination, validation, authorization, and cross-company isolation.
7. **Naming Conventions (6.4.4):**
   - **Models:** Singular PascalCase matching table (`Customer`, `ServiceLocation`, `WorkOrder`, `VendorInvoicePayment`).
   - **Repositories & Services:** Singular `<Entity>Repository` / `<Entity>Service` (e.g., `CustomerRepository`, `WorkOrderService`).
   - **Livewire Classes & Views:** Plural PascalCase folders (`app/Livewire/WorkOrders/Index.php`, `FormModal.php`, `Show.php`) mapped to kebab-case plural Blade paths (`resources/views/livewire/work-orders/index.blade.php`, `form-modal.blade.php`, `show.blade.php`).
   - **Policies & Tests:** Singular `<Entity>Policy` (`app/Policies/WorkOrderPolicy.php`) and plural `<Entities>Test` (`tests/Feature/WorkOrdersTest.php`).
   - **Routes, Modals & Livewire Events:** Kebab-case plural URIs/route names (`work-orders.index` or module-prefixed dot notation, `/work-orders`), kebab-case modal names (`work-order-modal`, `delete-work-order`), and kebab-case events (`open-work-order-modal`, `refresh-work-order-listing`, `delete-work-order`).
   - **Permission Slugs:** `<snake_plural_module>.<action>` matching seeded `permissions` table (e.g., `work_orders.view`, `customers.manage`, `payments.record`).
8. **Layer Responsibilities (6.4.5):**
   - **Livewire (`app/Livewire/`):** UI state (`#[Url]`, modal toggles), form input validation, authorization triggers (`$this->authorize(...)` / permissions), calling Services, dispatching `'flash'` / refresh events, closing Flux modals, and passing paginated results to Blade views. **Forbidden:** direct Eloquent writes, raw SQL, `DB::transaction()`, stock/invoice math.
   - **Service (`app/Services/`):** Business workflows, cross-entity validation/ownership verification, file upload/cleanup (`Storage::disk(...)`), financial & inventory calculations, `DB::transaction()` orchestration, dispatching events/notifications, delegating DB queries/writes to Repositories. **Forbidden:** Livewire UI state, HTTP requests/session flash, `Flux::modal()`.
   - **Repository (`app/Repositories/`):** Company-scoped Eloquent `Builder` construction (`where('company_id', $companyId)`), search/filter/allowlisted sort, eager loading, status count aggregations, `findForCompany`, and persistence calls (`create`/`update`/`delete`). **Forbidden:** business workflows, transactions, auth/session state, HTTP/UI concerns.
   - **Model (`app/Models/`):** `$fillable`, `casts()`, Eloquent relationships (`BelongsTo`, `HasMany`, `BelongsToMany`, `MorphTo`), and pure model-level scopes/read-only accessors. **Forbidden:** orchestration across multiple tables, HTTP/Livewire logic, or unguarded mass assignment.
9. **Reusable Module Folder Conventions (6.4.6):**
   - **Flat vs. Grouped Folders:** Follow existing flat-by-layer directories (`app/Livewire/<Module>/`, `app/Services/`, `app/Repositories/`, `app/Models/`, `app/Policies/`) to stay aligned with the `Projects` reference; only add sub-namespaces inside `Services/` or `Repositories/` when an aggregate clearly spans cohesive sub-workflows, and group Livewire components cleanly by domain folder (`app/Livewire/Customers/`, `app/Livewire/WorkOrders/`, `app/Livewire/Invoices/`, etc.).
   - **Shared Blade Components (`resources/views/components/`):** Reusable Flux/Tailwind UI partials (headers, empty states, status badges, confirmation modals) live in `resources/views/components/`, keeping `resources/views/livewire/<module>/` focused solely on module views.
   - **Domain Sub-components:** Complex modules (e.g., Quotations, Work Orders, Invoices, Purchase Orders) place child components (line items, assignments, service reports, materials) inside the parent module's Livewire & Blade folder (`app/Livewire/WorkOrders/Show.php`, `AssignmentsModal.php`, `MaterialsModal.php`) rather than proliferating top-level folders unless the child has its own independent navigation route.
10. **Repository Layer Contract (6.5.1):**
    - Follow `ProjectRepository` without speculative base-repository or interface bloat; each aggregate/module owns one concrete repository (`CustomerRepository`, `WorkOrderRepository`, etc.).
    - **Allowed in Repositories:** Company-scoped Eloquent `Builder` construction, search/filter/allowlisted-sort clauses, eager loading (`with(...)`), read lookups (`findForCompany`, `existsForCompany`, `getStatusCounts`, dropdown options), and single-model CRUD persistence (`create`, `update`, `delete`).
    - **Excluded from Repositories:** `DB::transaction()` orchestration, business math/totals, cross-module side effects, file storage, `Auth::user()` / session reads, and Livewire/HTTP concerns. Note: fix `ProjectService`'s habit of calling `$this->getAllProjects()->find($id)` inside `Service` by having `Repository` expose explicit `findForCompany(int $companyId, int $id)` and `update`/`delete` methods.
11. **Repository Dependency Injection Conventions (6.5.2):**
    - Inject concrete `<Entity>Repository` classes into `<Entity>Service` constructors using Laravel's zero-config container auto-resolution and PHP 8.4 constructor property promotion (`public function __construct(protected CustomerRepository $customerRepository) {}` or `private readonly`).
    - Repositories remain stateless (`__construct()` omitted unless injecting a stateless dependency) so Laravel can safely resolve or instantiate them in unit/feature tests.
    - **Strict boundary:** Never inject Repositories directly into Livewire components, Policies, or Controllers—Livewire depends on Services, and Services depend on Repositories.
    - Avoid manual `AppServiceProvider::register()` interface bindings unless multiple concrete drivers are genuinely needed.
12. **Company-Aware Query Conventions (6.5.3):**
    - Use explicit `int $companyId` scoping via a protected `baseQuery(int $companyId)` helper inside Repositories instead of hidden Eloquent global scopes (safe across HTTP, Livewire, queued jobs, and multi-company switches).
    - **20 direct-tenant tables:** Must anchor every query, lookup (`findForCompany`, `findOrFailForCompany`), count (`getStatusCounts`), and exists check with `->where('company_id', $companyId)` (matching composite DB indexes like `['company_id', 'status']`).
    - **4 child line-item tables (`quotation_items`, `invoice_items`, `purchase_order_items`, `purchase_receiving_items`):** Scope through a verified tenant-owned parent relation or `whereHas(...)` checking `company_id`.
    - **5 identity/RBAC tables (`companies`, `users`, `roles`, `permissions`, `role_permissions`):** Scope `companies` and `users` via verified `company_memberships`; keep `roles`/`permissions` global.
    - **Mandatory `orWhere` Grouping:** Wrap all multi-column search `orWhere` clauses inside `->where(function (Builder $q) { ... })` so `company_id = ?` is never bypassed by SQL precedence.
    - Never expose un-scoped `find($id)` or `all()` on tenant repositories.
13. **Search, Filtering & Sorting Conventions (6.5.4):**
    - **Search:** Trim `$search`; skip when empty; group all `LIKE` / `orWhere` / `orWhereHas` predicates inside `->where(fn (Builder $q) => ...)` to preserve `company_id` isolation.
    - **Filtering:** Treat `'all'`, `''`, and `null` as unfiltered; accept `array<string, mixed> $filters = []` (or explicit typed status/date args) for multi-filter modules (`status`, `customer_id`, `priority`, date ranges); scope `getStatusCounts(int $companyId)` to `baseQuery($companyId)` with `0` defaults for every expected status.
    - **Sorting:** Always allowlist `$sortField` against repository-defined `$allowedSortFields` (fallback `'id'`), normalize `$sortDirection` strictly to `'asc'|'desc'`, and append deterministic secondary `orderBy('id', 'desc')` when sorting non-unique columns.
14. **Pagination Query Conventions (6.5.5):**
    - **Builder First, Paginate Cleanly:** Repositories build and return a typed `Builder<TModel>` (`queryForCompany(...)`) with eager loading (`with(...)`) attached so the exact same query supports both UI pagination and exports; Services (or `paginateForCompany`) return `LengthAwarePaginator<int, TModel>` to Livewire.
    - **Clamp `perPage`:** Enforce safe page-size bounds (`in_array($perPage, [10, 25, 50, 100], true)` or fallback to `10`) so URL tampering (`?per_page=999999`) cannot trigger memory/DB DoS.
    - **Livewire `WithPagination` Lifecycle:** Keep `#[Url(as: 'per_page', history: true)] public int $perPage = 10;` and reset page (`$this->resetPage()`) in `updatedSearch()`, `updatedStatus()`, `updatedPerPage()`, `setStatus()`, `sortBy()`, and `resetFilters()`.
    - **Stable Ordering + View Rendering:** Deterministic secondary `orderBy('id', 'desc')` prevents duplicate/skipped rows across pages; render pagination controls via `{{ $items->links() }}` when `$items->hasPages()`.
15. **Service Layer Contract (6.6.1):**
    - Services own **all business logic, domain rules, and multi-step orchestration** (CRUD coordination, cross-entity company ownership verification, number generation, subtotal/tax/discount/balance math, stock ledger adjustments, status transitions, and file storage lifecycle).
    - Services wrap multi-table mutations inside `DB::transaction()`, delegate all DB reads/writes to Repositories, and throw clear domain/validation exceptions (`DomainException` / `ValidationException`) rather than touching HTTP/Livewire responses.
    - **Forbidden in Services:** `Flux::modal()`, Livewire `$this->dispatch()`, direct HTTP `Request` inspection, raw `DB::table()` queries when a Repository owns the aggregate, or trusting client-supplied `company_id`.
16. **Service Dependency Injection Conventions (6.6.2):**
    - **Livewire → Service:** Inject Services via Livewire **method injection** (`save(CustomerService $service)`, `render(CustomerService $service)`) matching `Projects\Index` & `FormModal`, or via `boot(CustomerService $service)` into a `protected` property when shared across many methods; **never** store Services in `public` Livewire properties.
    - **Service → Repository / Service:** Use concrete constructor property promotion (`protected readonly ...`) in Services so Laravel auto-resolves them with zero `AppServiceProvider` boilerplate; keep Services stateless and free of circular Service-to-Service dependencies.
17. **CRUD Service Conventions (6.6.3):**
    - Standardize tenant-scoped CRUD method signatures across Services:
      - `paginate(int $companyId, ?string $search = null, array $filters = [], string $sortField = 'id', string $sortDirection = 'desc', int $perPage = 10): LengthAwarePaginator`
      - `getStatusCounts(int $companyId): array`
      - `findOrFail(int $companyId, int $id): TModel`
      - `create(int $companyId, array $data): TModel` (sets `'company_id' => $companyId` server-side)
      - `update(int $companyId, int $id, array $data): TModel` (fetches via `findOrFailForCompany`, never trusting un-scoped IDs or overwriting `company_id`)
      - `delete(int $companyId, int $id): void` (fetches via `findOrFailForCompany`, guards foreign-key `restrictOnDelete` dependencies cleanly)
    - Always return the created/updated Eloquent model (not `bool|null` as in `ProjectService::updateProject`), and never pass `$request['company_id']` from client forms.
18. **Business Workflow Conventions (6.6.4):**
    - **Explicit Workflow Verbs:** Model state transitions and multi-entity operations as dedicated methods (`approve()`, `assignTechnician()`, `consumeMaterial()`, `receiveItems()`, `recordPayment()`) rather than sneaking state changes through generic `update()`.
    - **Cross-Entity Ownership Guards:** Before writing, verify every referenced foreign key (`customer_id`, `service_location_id`, `asset_id`, `quotation_id`, `work_order_id`, `user_id` membership) belongs to `$companyId` and satisfies relational consistency (e.g., `serviceLocation.customer_id === customer_id`).
    - **Server-Side Derived State:** Compute line totals, taxes, discounts, invoice balances, document numbers, and inventory stock mutations strictly inside Services—never trust client-computed totals.
    - **Fail-Fast Invariants:** Guard invalid transitions, over-receiving, insufficient stock, or overpayment before mutating and throw `ValidationException` / `DomainException`.
19. **Database Transaction Conventions (6.6.5):**
    - **Service-Owned Boundaries:** Only **Services** open `DB::transaction(fn () => ..., attempts: 3)`—never Repositories or Livewire components. Laravel automatically turns nested `DB::transaction()` calls into savepoints.
    - **Mandatory Transactional Workflows:** Company creation + initial owner membership; Quotation + items; WorkOrder + assignment; WorkOrderMaterial + stock deduction + `InventoryTransaction`; Invoice + items; CustomerPayment + Invoice status sync; PurchaseOrder + items; PurchaseReceiving + items + stock increment + `InventoryTransaction` + PO status update; VendorInvoicePayment + VendorInvoice status sync.
    - **Row-Level Locking (`lockForUpdate()`):** Use `lockForUpdate()` on `InventoryItem`, `Invoice`, `PurchaseOrder`, and `VendorInvoice` inside transactions when modifying quantities or balances to prevent concurrent race conditions.
    - **Side-Effect Safety (`DB::afterCommit`):** Dispatch emails, notifications, queued jobs, and file deletions *after* transaction commit so rolled-back workflows never send phantom notifications or delete needed files.
20. **Service-to-Repository Interaction Conventions (6.6.6):**
    - **Top-Down DAG Only:** `Livewire → Service → Repository → Model`. Repositories never inject or call Services.
    - **Zero Direct Model Queries in Services:** Services always read/write through Repositories (`findOrFailForCompany`, `findForCompanyForUpdate`, `create`, `update`, `delete`), eliminating `ProjectService`'s `$project->save()` / `$project->delete()` pattern.
    - **Read Collaborators via Repositories, Mutate Collaborators via Services:** Inject sibling Repositories for read/ownership verification (e.g., `CustomerRepository`, `ServiceLocationRepository`), and invoke sibling Services (e.g., `InventoryService::recordReceipt(...)`) when business side effects/ledger rules must stay centralized.
    - **Pre-Validated Server Payloads:** Services build clean, `company_id`-enforced `array<string, mixed>` payloads before passing them to Repositories.
21. **Existing Actions Directory Audit (6.7.1):**
    - `app/Actions/Fortify/CreateNewUser.php` (`CreatesNewUsers`) & `ResetUserPassword.php` (`ResetsUserPasswords`) are Fortify contract adapters bound in `FortifyServiceProvider::configureActions()`.
    - `app/Livewire/Actions/Logout.php` is a single-purpose invokable session teardown action (`__invoke()`) consumed by `Settings\DeleteUserForm`.
    - **Phase B Multi-Tenant Note:** `CreateNewUser` currently creates a standalone `User` with no `Company` or `CompanyMembership`; Phase B (Sections 7–8) will handle post-registration company onboarding/selection cleanly.
22. **Identified Reusable Operations (6.7.2):**
    - **Document Numbering:** Shared company-scoped sequential numbering (`QT`, `INV`, `PO`, `RCV`) across `quotations`, `invoices`, `purchase_orders`, and `purchase_receivings`.
    - **Line-Item Totals Calculation:** Shared monetary calculation (`line_total`, `subtotal`, `tax_amount`, `discount_amount`, `total_amount`) across quotations, invoices, and purchase orders.
    - **Company Context & Membership Resolution:** Shared helper/concern resolving verified active `company_id` across Livewire, middleware, and policies.
    - **Livewire Data-Table State Trait:** Shared search/status/sort/perPage/resetPage concern eliminating boilerplate repeated across 10+ `Index` components (modeled on `Projects\Index`).
    - **Tenant-Scoped File Storage:** Explicit disk storage/replacement/deletion scoped under `companies/{company_id}/{module}/`.
    - *(Rule: Extract only when 2+ modules genuinely share identical logic; never pre-extract single-use CRUD.)*
23. **Existing Concerns Directory Audit (6.7.3):**
    - `app/Concerns/PasswordValidationRules.php` & `app/Concerns/ProfileValidationRules.php` are pure PHP traits providing `protected` validation-rule helpers with full PHPStan `@return` PHPDocs.
    - Shared across both Fortify Actions (`CreateNewUser`, `ResetUserPassword`) and Livewire Settings components (`Profile`, `Security`, `DeleteUserForm`).
    - Future Concerns in `app/Concerns/` (e.g., Livewire table-state trait or company-context resolution trait) will follow this exact pattern: focused, stateless/narrow-state traits with `protected` methods and strict PHPDoc types.
24. **When to Use Actions vs. Services vs. Concerns (6.7.4):**
    - **Use a Service (`app/Services/`):** Default for all 29 business modules—entity CRUD, query pagination coordination, domain workflows, cross-entity ownership validation, financial/stock math, and `DB::transaction()` orchestration (`CustomerService`, `WorkOrderService`, `InvoiceService`, etc.).
    - **Use an Action (`app/Actions/` or `app/Livewire/Actions/`):** Strictly for (a) external framework/package contracts (Fortify's `CreateNewUser`, `ResetUserPassword`), (b) standalone HTTP/session UI actions (`Logout`), or (c) narrow, single-purpose cross-module operations shared by multiple Services (e.g., `GenerateDocumentNumberAction`, `CalculateLineItemTotalsAction`). Never split a Service's CRUD methods into separate `Create*Action`/`Update*Action`/`Delete*Action` files.
    - **Use a Concern (`app/Concerns/`):** Shared PHP traits mixed into Livewire components or Actions (`PasswordValidationRules`, `ProfileValidationRules`, `WithDataTableFilters`).
25. **Avoid Unnecessary Abstractions (6.7.5):**
    - **No 1-to-1 Repository/Service Interfaces:** Concrete classes inject directly via Laravel's container.
    - **No `BaseRepository` / `BaseService` / `BaseComponent` Inheritance Trees:** Avoid generic CRUD inheritance that hides schema differences and creates brittle PHPStan/override hacks; use narrow Concerns only when 2+ classes share identical boilerplate.
    - **No Speculative DTO/ValueObject/Event-Bus Ceremony:** Keep validated arrays (`array<string, mixed>`) between Livewire, Services, and Repositories unless a cross-module structure genuinely benefits from typing; introduce Laravel Events/Listeners only when decoupled side effects (emails, notifications, logs) truly exist.
    - **No Premature Packages or Micro-Actions:** Reject extra Composer packages unless solving a clear MVP need (e.g., Invoice PDF generation in Section 17.6).
26. **Existing Laravel Authentication Baseline (7.1):**
    - Session-based `'web'` guard + Eloquent `User` provider (`config/auth.php`).
    - Laravel Fortify (`config/fortify.php`, `FortifyServiceProvider.php`) handles registration, login, password resets, email verification, 2FA, and Passkeys using `resources/views/livewire/auth/*.blade.php` and rate limiters (`login`, `two-factor`, `passkeys`), redirecting authenticated users to `/dashboard`.
    - Baseline `tests/Feature/Auth` suite verified passing (19 tests, 43 assertions).
27. **User Model Authentication Configuration Audit (7.2):**
    - `App\Models\User` extends `Authenticatable`, implements `MustVerifyEmail` and `PasskeyUser`, and uses `HasFactory`, `Notifiable`, `PasskeyAuthenticatable`, and `TwoFactorAuthenticatable`.
    - Uses Laravel 13 `#[Fillable(['name', 'email', 'password', 'phone', 'status'])]` and `#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]`, with `'email_verified_at' => 'datetime'` and `'password' => 'hashed'` casts.
    - **Actionable Finding for Section 7.3:** `users.status` (`default('active')`) is not yet checked during Fortify login authentication (`Fortify::authenticateUsing(...)`), and `User` `@property` PHPDocs / `UserFactory` omit explicit `phone` and `status` defaults. Will address status enforcement cleanly in Section 7.3.
28. **Registration & Login Active Status Enforcement (7.3):**
    - Added `User::isActive(): bool`, explicit `'status' => 'active'` in `CreateNewUser` & `UserFactory` (`+ inactive()` state), and `Fortify::authenticateUsing(...)` in `FortifyServiceProvider` rejecting non-active accounts (`status !== 'active'`) with a validation error on `email` while preserving 2FA & rate limiting.
29. **Authenticated Application Routes Baseline (7.4):**
    - `routes/web.php` enforces `['auth', 'verified']` across `dashboard` and `projects` (using `Route::livewire(...)` aligned with `routes/settings.php`) and isolates public (`home`) and account settings (`routes/settings.php`) cleanly ahead of Section 9 tenant middleware.
30. **Password Reset & Session Security Audit (7.5):**
    - Password resets expire in 60 min (60s throttle) via `password_reset_tokens` & `ResetUserPassword` (`PasswordValidationRules` + 12-char production defaults).
    - Database-backed sessions (`sessions` table, 120-min lifetime, `http_only => true`, `same_site => 'lax'`) wipe active context via `Session::invalidate()` + `regenerateToken()` on logout. Production deployment (Section 31) will enable `SESSION_SECURE_COOKIE=true` & `SESSION_ENCRYPT=true`.
31. **Company Membership Architecture (8.1):**
    - Multi-tenancy connects global `users` to tenant `companies` through `company_memberships` (`company_id`, `user_id`, `role_id`, `status`, unique `['company_id', 'user_id']`).
    - Supports one user belonging to multiple companies with distinct roles per company, and requires **both** `company.status === 'active'` and `membership.status === 'active'` for active tenant access.
    - **Actionable Findings for Section 8.2:** `CompanyMembership.php` has invalid `quotations()`/`invoices()` relations (`quotations` & `invoices` reference `company_id`/`created_by_user_id`, not `company_membership_id`), and `Company.php` lists `'postal_code'` in `$fillable` though `companies` table has no `postal_code` column. Will fix and PHPStan-type both in 8.2.
32. **Company & CompanyMembership Relationship Cleanup (8.2):**
    - Removed nonexistent `'postal_code'` from `Company::$fillable`; removed invalid `quotations()`/`invoices()` from `CompanyMembership`.
    - Added `isActive()` + `scopeActive()` on `Company` & `CompanyMembership`, plus `Company::users()` and `User::companies()` `BelongsToMany` relations (`withPivot(['role_id', 'status'])`).
    - Added Larastan Level 7 generic docblocks across `Company`, `CompanyMembership`, `Role`, and `User`, verified with `phpstan` (0 errors), `pint`, and `CompanyMembershipRelationshipsTest` (3 passed, 14 assertions).
33. **Active Company Selection Rules (8.3):**
    - **Storage:** Store `active_company_id` strictly inside Laravel's server-side `sessions` table (`session('active_company_id')`), never in client cookies, URLs, or public Livewire properties.
    - **Resolution Order for Authenticated Active User:** (1) Verify `session('active_company_id')` matches an `active` `CompanyMembership` on an `active` `Company` (forgetting stale/suspended IDs immediately); (2) Otherwise fall back to the first deterministic `active` membership (`orderBy('id')`) and persist it in session; (3) If user has 0 active memberships, return `null` (handled in 8.8 / Section 9 middleware via onboarding/no-company screen).
    - **Request Lifecycle Caching:** Resolve and memoize the active `CompanyMembership` (eager-loading `company` & `role`) once per HTTP/Livewire request with explicit `clear()` on switch/logout.
34. **Company Context Resolution Implementation (8.4):**
    - Created `app/Repositories/CompanyMembershipRepository.php` (`findActiveMembershipForUser`, `findFirstActiveMembershipForUser`, `getActiveMembershipsForUser`).
    - Created `app/Services/CompanyContextService.php` implementing `resolve(?User $user = null): ?CompanyMembership` & `clear(bool $forgetSession = false): void`, registered as `$this->app->scoped(CompanyContextService::class)` in `AppServiceProvider`.
    - Verified via Pint, PHPStan Level 7, and `CompanyContextResolutionTest`.
35. **Current Company Access API (8.5):**
    - Extended `CompanyContextService` with nullable accessors (`hasCompany()`, `membership()`, `company()`, `companyId()`, `role()`) and strict tenant-protected accessors (`requireMembership()`, `requireCompany()`, `requireCompanyId()` throwing `RuntimeException` when missing).
    - Created `app/Concerns/InteractsWithCompanyContext.php` trait exposing `protected` `currentCompany()`, `currentCompanyId()`, `currentMembership()`, `currentRole()`, and `hasActiveCompany()` helpers for Livewire components.
36. **Multi-Company Membership Awareness (8.6):**
    - Extended `CompanyContextService` with request-memoized `accessibleMemberships()` and `accessibleCompanies()`, plus `hasMultipleCompanies()`, `membershipForCompany()`, and `belongsToCompany()` filtering strictly to active users, active memberships, and active companies.
    - Extended `app/Concerns/InteractsWithCompanyContext.php` with `accessibleMemberships()`, `accessibleCompanies()`, `hasMultipleCompanies()`, and `belongsToCompany()` helpers for multi-company Livewire components while preserving strict per-company role isolation.
37. **Server-Verified Company Switching (8.7):**
    - Added `CompanyContextService::switchCompany(int $companyId, ?User $user = null)` validating target company membership directly via `CompanyMembershipRepository::findActiveMembershipForUser()`, updating `active_company_id` session state, and refreshing memoized context.
    - Created `App\Livewire\CompanySwitcher` (`resources/views/livewire/company-switcher.blade.php`) mounted inside `resources/views/layouts/app/sidebar.blade.php`, aborting unauthorized switch attempts with HTTP `403` and redirecting cleanly to `dashboard` via Livewire navigation on valid switches.
38. **No-Active-Company Handling & Onboarding Flow (8.8):**
    - Added `CompanyContextService::needsCompanyOnboarding()` and `InteractsWithCompanyContext::needsCompanyOnboarding()` identifying active authenticated users without any active company membership (including after suspended-company session eviction).
    - Created `App\Repositories\CompanyRepository` and `App\Services\CompanyOnboardingService` (`createCompanyForUser()` inside `DB::transaction(..., attempts: 3)` creating an `active` `Company`, resolving/creating the `owner` `Role`, creating an `active` `CompanyMembership`, and activating session context on commit).
    - Created `App\Livewire\Onboarding\CreateCompany` (`onboarding/company` route named `company.onboarding`) and added clear empty-state onboarding prompts in `company-switcher.blade.php` and `dashboard.blade.php`.
39. **Laravel 13 & Livewire 4 Middleware Execution Audit (9.1):**
    - Audited `bootstrap/app.php` (`withMiddleware(...)`), `routes/web.php`, `routes/settings.php`, `php artisan route:list`, and Livewire's `PersistentMiddleware` mechanism (`vendor/livewire/livewire/src/Mechanisms/PersistentMiddleware/PersistentMiddleware.php`).
    - Confirmed standard HTTP request order (`web` -> `Authenticate` -> `EnsureEmailIsVerified` -> route handler) and discovered that subsequent Livewire requests (`POST livewire-.../update`) do **not** automatically re-run custom route middleware unless registered via `Livewire::addPersistentMiddleware([...])`.
    - Locked middleware execution rule for 9.2–9.3: tenant context middleware must execute after `web` (session) + `auth` + `verified`, and be registered in both `bootstrap/app.php` alias and `Livewire::addPersistentMiddleware(...)`.
40. **Company Context Middleware Implementation (9.2):**
    - Created `App\Http\Middleware\EnsureCompanyContext` delegating resolution to `CompanyContextService::resolve($user)`.
    - Guards guest requests (`login` redirect or `401` JSON), blocks inactive users with context/session eviction (`403`), redirects users lacking an active company to `company.onboarding` (or `403` for JSON requests), and allows verified active-company requests to proceed cleanly.
41. **Middleware Registration & Persistent Livewire Lifecycle (9.3):**
    - Registered the `'company.context'` middleware alias in `bootstrap/app.php` mapped to `EnsureCompanyContext::class`, with explicit priority placement after `EnsureEmailIsVerified` / `Authenticate` and before `SubstituteBindings`.
    - Registered `EnsureCompanyContext::class` in `AppServiceProvider::boot()` via `Livewire::addPersistentMiddleware([EnsureCompanyContext::class])` so subsequent `POST livewire-.../update` requests automatically re-run tenant context checks.
42. **Tenant-Aware Route Group Separation (9.4):**
    - Structured `routes/web.php` into three explicit boundary tiers: (1) Public (`home`), (2) Authenticated & Verified Non-Tenant (`company.onboarding`, starter reference `projects`, plus account-level `routes/settings.php`), and (3) Tenant-Aware (`['auth', 'verified', 'company.context']` wrapping `dashboard` and all upcoming Phase D/E tenant modules).
    - Verified un-onboarded users can still reach `company.onboarding` and `settings/*` cleanly without redirect loops while tenant routes enforce active company context.
43. **Pre-Resolution Membership Verification (9.5):**
    - Added `CompanyContextService::resolveFresh()`, `verifyActiveMembership()`, and `resolveForVerifiedCompany()`, plus extracted shared `cacheResolvedMembership()` helper to prevent duplicate state assignment.
    - Updated `EnsureCompanyContext` to force-verify membership directly against the database via `resolveFresh()` (preventing stale request-memory cache from hiding revoked memberships or suspended companies) and to strictly validate any explicit `{company}` route parameter via `resolveForVerifiedCompany()` without falling back to another company on mismatch.
44. **Unauthorized Company Access Handling (9.6):**
    - Created `App\Exceptions\UnauthorizedCompanyAccessException` (extending `AccessDeniedHttpException`) and configured `$exceptions->dontReport(...)` in `bootstrap/app.php`.
    - Added structured security warning logging (`denyUnauthorizedAccess`) and parameter-tampering detection (`submitted_company_id_mismatch`) in `EnsureCompanyContext`, reused `UnauthorizedCompanyAccessException` + logging in `CompanySwitcher`, and added clean brand-consistent `resources/views/errors/403.blade.php` with JSON 403 parity.
45. **End-to-End Livewire Tenant Context Verification (9.7):**
    - Created `tests/Feature/LivewireTenantContextTest.php` verifying both consecutive `Livewire::test(...)` component interactions (role & company isolation across switches) and real HTTP `POST default-livewire.update` requests hitting Livewire's `PersistentMiddleware` pipeline.
    - Verified mid-session membership revocation and user deactivation between initial `GET /dashboard` and `POST /livewire-.../update` are intercepted immediately by `EnsureCompanyContext` with `403` and session eviction.
46. **Roles & Permissions Schema Audit (10.1):**
    - Audited `roles`, `permissions`, `role_permissions`, and `company_memberships` migrations plus `Role`, `Permission`, `RolePermission`, and `DatabaseSeeder.php`.
    - Confirmed global role/permission catalogs (no `company_id`), unique `slug` constraints, composite unique `role_permissions(role_id, permission_id)` and `company_memberships(company_id, user_id)`, `restrictOnDelete()` on `company_memberships.role_id`, and 4 seeded roles (`owner`, `admin`, `manager`, `technician`) + 32 `<module>.<action>` permissions in `DatabaseSeeder.php`.
    - Logged model relationship typing & missing `RolePermission` / `Permission` generic cleanup targets for 10.2 and standalone seeding refactor targets for 10.3–10.5.
47. **Role-Permission Eloquent Relationships (10.2):**
    - Completed strict Eloquent relationship mappings & Larastan Level 7 generics across `Role` (`memberships()`, `permissions()`, `rolePermissions()`), `Permission` (`roles()`, `rolePermissions()`), and `RolePermission` (`role()`, `permission()`).
    - Verified multi-tenant RBAC traversal (`User -> CompanyMembership -> Role -> Permission`), composite unique index enforcement, and inverse pivot queries via `RolePermissionRelationshipsTest`.
48. **Canonical MVP Role Structure & RoleSeeder (10.3):**
    - Created `App\Enums\CompanyRole` (`Owner`, `Admin`, `Manager`, `Technician`) defining canonical role slugs, display labels, workspace scope descriptions, and numeric privilege ranks (`400`, `300`, `200`, `100`).
    - Added `Role::companyRole()` and `Role::isSystemRole()`, extracted idempotent `Database\Seeders\RoleSeeder` called from `DatabaseSeeder`, replaced magic `'owner'` string in `CompanyMembershipRepository`, and verified with `MvpRoleStructureTest`.
49. **Role Management Layer & UI (10.4):**
    - Created `App\Repositories\RoleRepository` (company-scoped membership counts without leaking cross-tenant counts) and `App\Services\RoleService` (DB-transactional CRUD, slug normalization, immutable system-role slugs, system-role delete guard, and global membership assignment FK guard).
    - Created `App\Livewire\Roles\Index` and `App\Livewire\Roles\FormModal` (`roles/index.blade.php`, `roles/form-modal.blade.php`) mounted at tenant-protected `roles.index` (`/roles`), enforcing privileged-role (`Owner`/`Admin`) access until granular `roles.manage` permission checks land in 10.7.
50. **Permission Catalog, Seeder & Matrix Management (10.5):**
    - Created `App\Enums\SystemPermission` defining all 33 canonical MVP permission slugs, labels, module groups, and default role-permission mappings; extracted `Database\Seeders\PermissionSeeder` called by `DatabaseSeeder`.
    - Added `Permission::systemPermission()`, `isSystemPermission()`, and `moduleLabel()`, plus `App\Repositories\PermissionRepository` and `App\Services\PermissionService` (grouped catalog, transactional role-permission sync protecting `Owner` full access, system-permission immutability/delete guards).
    - Created `App\Livewire\Roles\ManagePermissionsModal` (`roles/manage-permissions-modal.blade.php`) wired into `roles/index.blade.php` for configuring role permissions safely.
51. **Company Membership Role Assignment (10.6):**
    - Extended `CompanyMembershipRepository` with company-scoped `queryForCompany()`, `findOrFailForCompany()`, `countActiveOwnersForCompany()`, and `updateRole()`.
    - Created `App\Services\CompanyMembershipService` (`paginateForCompany()`, `assignRole()`) enforcing tenant boundaries, privilege escalation prevention (`Admin` cannot assign/modify `Owner`), last-active-owner protection inside `DB::transaction()`, and automatic `CompanyContextService` cache invalidation when modifying the current user's active role.
    - Created `App\Livewire\Memberships\Index` (`resources/views/livewire/memberships/index.blade.php`) mounted at tenant-aware `/members` (`members.index`).
52. **Tenant-Aware Permission Checking Engine (10.7):**
    - Updated `CompanyMembershipRepository` to eager-load `role.permissions` cleanly, and added `permissionSlugs()` + `hasPermission()` on `Role` (`CompanyRole::Owner` always retains full system permissions while all other roles evaluate loaded `role_permissions`).
    - Added `permissionSlugs()`, `hasPermission()`, `hasAnyPermission()`, `hasAllPermissions()`, and `authorizePermission()` to `CompanyContextService` and `InteractsWithCompanyContext`.
    - Integrated `Gate::after(...)` in `AppServiceProvider::boot()` for string abilities (`$arguments === []`) so `@can(...)`, `$user->can(...)`, and `'can:...'` route middleware evaluate active-company role permissions without interfering with Section 11 model Policies.
    - Upgraded `Roles\Index`, `Roles\FormModal`, `Roles\ManagePermissionsModal`, `Memberships\Index`, `CompanyMembershipService`, and `routes/web.php` (`/roles` & `/members`) to enforce `SystemPermission::RolesManage`.
53. **Role & Permission-Based Sidebar Navigation (10.8):**
    - Created `App\Services\NavigationService` filtering declarative sidebar groups/items by `Route::has()`, active company presence (`requires_company` / `requires_no_company`), and active-company permissions (`CompanyContextService::hasAnyPermission`), omitting empty groups automatically.
    - Updated `resources/views/layouts/app/sidebar.blade.php` to render role/permission-aware navigation dynamically across `Owner`, `Admin`, `Manager`, `Technician`, custom roles, company switches, and zero-company onboarding users.
54. **Laravel Authorization & Policy Architecture Audit (11.1):**
    - Audited `app/Policies/` (not yet created), `AppServiceProvider::boot()` `Gate::after(...)`, Laravel 13 `Gate::guessPolicyName()` auto-discovery (`App\Models\<Entity>` -> `App\Policies\<Entity>Policy`), and Livewire 4's built-in `AuthorizesRequests` (`$this->authorize(...)`).
    - Locked Section 11 multi-tenant authorization rules: (1) Zero-argument permission abilities evaluate active-company permissions via `Gate::after`; (2) Model/class abilities (`$this->authorize('update', $record)`) resolve dedicated Policies combining active-company role permission + strict record ownership (`$record->company_id === $activeCompanyId`)—never bypassed even for `Owner`.
55. **Authorization Policies Scaffold & Auto-Discovery (11.2):**
    - Created shared `App\Policies\Concerns\AuthorizesTenantResources` trait eliminating policy boilerplate (`allowsCompanyPermission`, `allowsAnyCompanyPermission`, `allowsForCompany`, `allowsCompanyRecordPermission`, `allowsAnyCompanyRecordPermission`).
    - Created 19 Laravel 13 auto-discovered Policies in `app/Policies/` (`CompanyPolicy`, `CompanyMembershipPolicy`, `RolePolicy`, `PermissionPolicy`, `CustomerPolicy`, `ServiceLocationPolicy`, `ServicePolicy`, `AssetPolicy`, `InventoryItemPolicy`, `QuotationPolicy`, `WorkOrderPolicy`, `ServiceReportPolicy`, `InvoicePolicy`, `CustomerPaymentPolicy`, `VendorPolicy`, `PurchaseOrderPolicy`, `PurchaseReceivingPolicy`, `VendorInvoicePolicy`, `ExpensePolicy`) and verified discovery + class-level checks via `AuthorizationPoliciesDiscoveryTest`.
56. **Company-Level Policy Access Enforcement (11.3):**
    - Strengthened `AuthorizesTenantResources` with `activeVerifiedMembership()` and `hasActiveCompanyAccess()` validating active user status, active `CompanyMembership`, and active `Company` status directly inside every Policy evaluation (even when invoked outside HTTP middleware).
    - Extended `CompanyPolicy` with `switch` and `manageSettings` abilities gated by active company access and `SystemPermission::CompanySettings`; verified across zero-company, inactive, suspended-company, and multi-company switches in `CompanyLevelAccessChecksTest`.
57. **Record-Level & Child-Aggregate Access Checks (11.4):**
    - Extended `AuthorizesTenantResources` with parent-derived (`allowsRelatedCompanyRecordPermission`, `allowsAnyRelatedCompanyRecordPermission`) and parent-child consistency (`allowsConsistentChildRecordPermission`, `allowsAnyConsistentChildRecordPermission`) checks.
    - Created 8 child/ledger Policies (`QuotationItemPolicy`, `InvoiceItemPolicy`, `PurchaseOrderItemPolicy`, `PurchaseReceivingItemPolicy`, `WorkOrderAssignmentPolicy`, `WorkOrderMaterialPolicy`, `InventoryTransactionPolicy`, `VendorInvoicePaymentPolicy`) and hardened `ServiceLocationPolicy` + `ServiceReportPolicy` against cross-company parent mismatches (bringing `app/Policies/` to 27 auto-discovered Policies).
58. **Secured Livewire Actions & Locked Snapshot Properties (11.5):**
    - Wired `$this->authorize(...)` and `Gate::denies(...)` Policy enforcement directly inside `CompanySwitcher::switchCompany`, `Onboarding\CreateCompany`, `Roles\Index`, `Roles\FormModal`, `Roles\ManagePermissionsModal`, and `Memberships\Index` (`CompanyPolicy`, `RolePolicy`, `CompanyMembershipPolicy`)—enforcing class-level authorization before ID lookups to avoid `404` info leaks.
    - Protected mutable primary/flag properties (`$roleId`, `$deleteRoleId`, `$isSystemRole`, `$isOwnerRole`) using Livewire `#[Locked]` attributes; added `CompanyRepository::find()` & `CompanyMembershipRepository::find()` lookup helpers.
59. **Secure Delete & Update Lifecycle Invariants (11.6):**
    - Added `activeRoleIsOwner()` and `recordHasStatus()` helpers to `AuthorizesTenantResources`.
    - Hardened RBAC Policies: `RolePolicy` blocks deleting system/assigned roles and modifying `Owner` permissions (keeping `ManagePermissionsModal` read-only view via `view` ability); `PermissionPolicy` blocks deleting system/assigned permissions; `CompanyMembershipPolicy` enforces no self-delete, no `Admin` modifying/deleting `Owner`, and last-active-owner retention.
    - Hardened Financial & Ledger Policies: locked `InventoryTransactionPolicy` as append-only (`update`/`delete => false`), and blocked unsafe deletes/edits across finalized `Quotation`/`QuotationItem`, `Invoice`/`InvoiceItem`, `PurchaseOrder`/`PurchaseOrderItem`, `PurchaseReceiving`/`PurchaseReceivingItem`, `VendorInvoice`, and completed `WorkOrder` records.
60. **Cross-Company Data Access Prevention Matrix (11.7):**
    - Created `tests/Feature/CrossCompanyDataAccessPreventionTest.php` verifying cross-tenant denial (`Owner A` blocked across all 25 tenant-scoped business/membership Policies for `Company B`), dual-company membership isolation before/after `switchCompany()`, HTTP `company_id` query tampering rejection, and Livewire cross-company `CompanySwitcher` + `Memberships\Index::assignRole` `403` enforcement.
61. **Existing Livewire Validation Audit (12.1):**
    - Audited `Projects\FormModal`, `Onboarding\CreateCompany`, `Roles\FormModal`, `Memberships\Index`, `Settings\Profile`, `Settings\Security`, `Concerns\ProfileValidationRules`, `Concerns\PasswordValidationRules`, and `resources/views/livewire/**/*.blade.php`.
    - Found three un-standardized patterns: component `rules()` methods (`FormModal`, `CreateCompany`), Concern-injected `$this->validate($this->...())` (`Profile`, `Security`), and inline `#[Validate]` / ad-hoc `$this->validate([...])` (`Security::$code`, `Memberships\Index`).
    - Identified five target gaps for 12.2–12.7: (1) standardized custom messages/attributes (`12.2`), (2) consistent create/update reset + uniqueness ignore conventions (`12.3`), (3) company-scoped `unique(table, col)` rules matching `(company_id, column)` composite indexes (`12.4`), (4) company-scoped `exists(table, id)` + parent-child ownership validation (`12.5`), (5) reusable file MIME/size validation (`12.6`), and (6) explicit error display on non-Flux inputs (`<select>`, checkbox groups) (`12.7`).
62. **Standardized Validation Rules, Messages & Attributes (12.2):**
    - Created `app/Concerns/ValidatesTenantForms.php` providing schema-aligned primitive rule builders (`shortTextRules`, `codeIdentifierRules`, `emailFieldRules`, `phoneFieldRules`, `notesRules`, `moneyRules`, `quantityRules`, `percentageRules`, `statusRules`), centralized friendly `messages()`, and human-readable `validationAttributes()`.
    - Adopted `ValidatesTenantForms` across `Onboarding\CreateCompany`, `Roles\FormModal`, and `Memberships\Index` (`selectedRoles.*` -> `'role'`, `company name`, `company email`, `role slug`) and verified via `ValidationRulesAndMessagesTest`.
63. **Create vs. Update Validation Lifecycle (12.3):**
    - Extended `ValidatesTenantForms` with `isUpdating()`, `requiredOnCreate()`, `uniqueRule()`, `mergeModeRules()`, `beginFormValidation()`, and `finishFormValidation()`.
    - Upgraded `Roles\FormModal` to separate create/update rules cleanly (`uniqueRule` ignoring `$roleId` on update) and reset stale modal fields & error bags whenever switching between Edit and Create modes (`CreateAndUpdateValidationTest`).
64. **Company-Aware Unique Validation (12.4):**
    - Audited composite `(company_id, <column>)` unique constraints across all 29 business migrations (`assets.asset_code`, `inventory_items.sku`, `quotations.quotation_number`, `invoices.invoice_number`, `purchase_orders.po_number`, `purchase_receivings.receiving_number`, `vendor_invoices.invoice_number`, `company_memberships.user_id`).
    - Extended `ValidatesTenantForms` with `resolveValidationCompanyId()` (explicit ID or fail-closed `CompanyContextService::requireCompanyId()`), `companyUniqueRule($table, $column, $ignoreId, $companyId, $scope)`, and friendly attributes for all tenant document numbers (`CompanyAwareUniqueValidationTest`).
65. **Related Record & Parent-Consistency Validation (12.5):**
    - Extended `ValidatesTenantForms` with `existsRule()`, `companyExistsRule()`, `companyRelatedRecordRules()`, `companyChildRecordRules()` (enforcing both `company_id` ownership and matching parent FK such as `service_locations.customer_id`), and `companyMemberUserRules()` (requiring active `company_memberships` and active `users` status), plus friendly labels for `technician_user_id`, `received_by_user_id`, and `submitted_by_user_id`.
    - Updated `Memberships\Index` to use `$this->existsRule('roles', 'id')` and verified cross-tenant/parent-child/member checks via `RelatedRecordsValidationTest`.
66. **Reusable File & Upload Validation (12.6):**
    - Extended `ValidatesTenantForms` with `imageFileRules()` (raster formats `jpg/jpeg/png/webp`, SVG disabled by default, optional `Dimensions`, configurable KB cap), `documentFileRules()` (`pdf/jpg/jpeg/png/webp`, MIME + extension checks, configurable KB cap), and `multipleFilesRules()` (array upload count limit).
    - Added friendly file messages (`file`, `image`, `mimes`, `mimetypes`, `extensions`, nested `max.file` / `max.array`) and upload labels (`logo`, `photo`, `photos.*`, `attachment`, `attachments.*`, `document`, `receipt`), verified via `WithFileUploads` + `UploadedFile::fake()` in `FileValidationTest`.
67. **Standardized Validation Error Display (12.7):**
    - Created reusable `resources/views/components/validation-summary.blade.php` using accessible `<flux:callout variant="danger" role="alert">` with deduplicated messages and optional `:fields` filtering.
    - Standardized UI rules: (1) Flux `<flux:input>` / `<flux:select>` / `<flux:textarea>` handle inline `<flux:error>` natively; (2) custom/raw HTML `<select>` (`memberships/index.blade.php`) and checkbox groups (`roles/manage-permissions-modal.blade.php`) must render `<flux:error>` + red border states (`border-red-500`); (3) form/modal views (`onboarding/create-company.blade.php`, `roles/form-modal.blade.php`, `roles/manage-permissions-modal.blade.php`) include `<x-validation-summary />` (`ValidationErrorDisplayTest`).
68. **Laravel Filesystem Configuration Audit (13.1):**
    - Audited `config/filesystems.php`, `.env` / `.env.example` (`FILESYSTEM_DISK=local`), `storage/app/`, `public/storage`, `ProjectService.php`, and Livewire's default `temporary_file_upload` configuration (`vendor/livewire/livewire/config/livewire.php`; `config/livewire.php` not yet published).
    - Verified `'local'` maps to `storage/app/private` (`serve => true`), `'public'` maps to `storage/app/public` (`visibility => public`), and Livewire temporary uploads currently land in `storage/app/private/livewire-tmp` (`max:12288`, `throttle:60,1`).
    - Identified key gaps for 13.2–13.7: (1) `ProjectService` stores logos on `'public'` but deletes via default `'local'` (`Storage::exists`/`delete` disk mismatch), (2) `public/storage` is currently a plain directory rather than a symlink/junction, and (3) tenant-scoped public vs. private disk helpers, company/module folder paths, safe replacement/deletion, and authorized private file streaming are not yet configured.
69. **Public & Private Storage Configuration (13.2):**
    - Configured explicit `public_disk` (`public`) and `private_disk` (`private`) mappings in `config/filesystems.php` and `.env.example`, with `'private'` pointing to `storage/app/private`, `'visibility' => 'private'`, and `'serve' => false` (preventing unauthorized direct route exposure outside Section 13.7).
    - Replaced the duplicate `public/storage` directory copy with a live `php artisan storage:link` link to `storage/app/public`.
    - Created `App\Services\TenantStorageService` providing fail-safe private-by-default disk resolution (`privateDisk()`, `publicDisk()`, `disk()`, `diskName()`, `publicUrl()`), verified via `PublicAndPrivateStorageTest`.
70. **Livewire Temporary File Upload Hardening (13.3):**
    - Published `config/livewire.php` (`php artisan livewire:publish --config`) and documented `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK=private` in `.env.example`.
    - Configured `temporary_file_upload` to stage uploads on `'private'` (`storage/app/private/livewire-tmp`), preserve signed `['web', 'throttle:60,1']` route protection, enforce global MIME/size rules (`jpg,jpeg,png,webp,pdf`, `max:10240`), and restrict `preview_mimes` to `['png', 'jpg', 'jpeg', 'webp']` (blocking temporary SVG previews), verified via `LivewireFileUploadConfigTest`.
71. **Service-Layer Image Upload & Validation (13.4):**
    - Extended `App\Services\TenantStorageService` with defense-in-depth `validateImage()`, `storeImage()`, and atomic-batch `storeImages()` helpers enforcing raster-only types (`jpg/jpeg/png/webp`, SVG disabled), max KB cap, optional `Dimensions`, directory traversal guards (`..`), and hashed disk filenames on explicit `public` or `private` disks.
    - Verified valid uploads, SVG/PDF/oversized rejection, path-traversal guards, zero orphan writes on failed multi-image batches, and Livewire `WithFileUploads` integration in `ImageUploadAndValidationTest`.
72. **Safe File Replacement & Deletion Lifecycle (13.5):**
    - Extended `App\Services\TenantStorageService` with `validateDocument()`, `storeDocument()`, safe-ordered `replaceImage()` / `replaceDocument()` (validate & store replacement BEFORE deleting previous file on explicit public/private disk), `deleteFile()`, `deleteFiles()`, and transaction-aware `deleteFileAfterCommit()` using `DB::afterCommit()`, plus null/whitespace and traversal (`..`, `\0`) guards (`FileReplacementAndDeletionTest`).
73. **Company & Module Storage Organization (13.6):**
    - Standardized canonical `companies/{company_id}/{module}/{scope?}` directory hierarchy on `TenantStorageService` (`companyRootDirectory()`, `companyModuleDirectory()`), prefix isolation checks (`belongsToCompanyDirectory()`, `assertCompanyOwnedPath()`), and tenant-scoped wrappers (`storeCompanyImage`, `storeCompanyImages`, `storeCompanyDocument`, `replaceCompanyImage`, `replaceCompanyDocument`, `deleteCompanyFile`, `deleteCompanyModuleDirectory`).
    - Blocked cross-company file replacement/deletion and sibling-prefix collisions (e.g., `companies/12` vs `companies/120`), verified via `CompanyModuleFileOrganizationTest`.
74. **Secure Private Document Access & Streaming (13.7):**
    - Created `App\Http\Controllers\PrivateDocumentController` and registered `tenant.documents.show` (`/documents/{path}`) inside the `['auth', 'verified', 'company.context']` middleware group in `routes/web.php`.
    - Extended `TenantStorageService` with `parseCompanyModulePath()`, `permissionsForPrivateModule()` (fail-closed for unmapped modules), and `privateDocumentUrl()`.
    - Enforced active-company ownership (`UnauthorizedCompanyAccessException` + audit log warning on cross-company access), module `SystemPermission` checks, path-traversal `404` guards, and safe inline/attachment streaming headers (`X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store, max-age=0`), verified via `SecurePrivateDocumentAccessTest`.
75. **Common Application Layouts (14.1):**
    - Standardized `resources/views/layouts/app.blade.php` (`layouts::app`, Livewire default `component_layout`) with configurable `maxWidth` (`2xl`–`7xl`/`full`, default `7xl`), responsive padding (`padded`), and vertical content spacing (`data-test="app-main-container"`).
    - Hardened `resources/views/layouts/app/sidebar.blade.php` desktop and mobile user menus inside `@auth` guards (preventing null-user crashes outside authenticated contexts) and unified `dark:bg-zinc-900` shell styling.
    - Created `resources/views/layouts/print.blade.php` (`<x-layouts::print>`) providing a sidebar-free printable/PDF document layout (`print-layout-container`) for upcoming Quotations, Invoices, and Service Reports (`ApplicationLayoutsTest`).
76. **Configured Facility Management Sidebar Navigation (14.2):**
    - Expanded `App\Services\NavigationService` with the declarative 6-group SaaS navigation manifest (`Platform`, `Operations`, `Customers & Catalog`, `Billing & Purchasing`, `Reports`, `Access & Workspace`) plus `homeRoute()`, continuing to auto-filter by `Route::has()`, company context, and `SystemPermission`.
    - Updated `resources/views/layouts/app/sidebar.blade.php` to bind the brand link dynamically to `homeRoute()`, remove external starter-kit placeholder links (`Repository` / `Documentation`), and render an authenticated `Settings` shortcut (`nav-settings`, verified via `SidebarNavigationConfigurationTest`).
77. **Reusable Page Header Component (14.3):**
    - Created `resources/views/components/page-header.blade.php` (`<x-page-header />`) supporting `title`, optional `description`, optional `backHref`/`backLabel` navigation button, inline `badge` slot, right-aligned `actions` slot, and optional `separator` (`flux:separator`).
    - Adopted `<x-page-header />` across `livewire/roles/index.blade.php`, `livewire/memberships/index.blade.php`, and `livewire/onboarding/create-company.blade.php`, eliminating duplicate heading/button markup (`ReusablePageHeaderTest`).
78. **Reusable Data Table Component Suite (14.4):**
    - Created `resources/views/components/data-table/` (`index`, `head`, `th`, `body`, `row`, `td`, `empty`) standardizing bordered dark/light table shells, `aria-sort` + clickable `wire:click="sortBy(...)"` headers with directional chevron indicators, cell formatting modifiers (`align`, `muted`, `mono`, `nowrap`), empty row fallback, and `paginator` links.
    - Refactored `livewire/roles/index.blade.php` and `livewire/memberships/index.blade.php` to consume `<x-data-table>` cleanly (`ReusableDataTableTest`).
79. **Reusable Search & Filter Interface (14.5):**
    - Created `resources/views/components/filter-bar/` (`index.blade.php` and `chip.blade.php`) unifying debounced search input (`wire:model.live.debounce.300ms`, clearable), custom filter dropdown slots (`filters`), standardized per-page selector (`10/25/50/100 / page`), paginated results counter (`Showing X–Y of Z results`), removable active filter chips (`<x-filter-bar.chip>`), and `resetFilters()` action controls.
    - Added `resetFilters()` to `Roles\Index` and `Memberships\Index` and refactored both views onto `<x-filter-bar>` (`SearchAndFilterInterfaceTest`).
80. **Reusable Form Pattern Component Suite (14.6):**
    - Created `resources/views/components/form/` (`card.blade.php`, `section.blade.php`, `actions.blade.php`) standardizing bordered card vs. modal-embedded `:card="false"` `<form>` wrappers with automatic `<x-validation-summary />`, responsive 1/2/3-column grid sections with optional dividers, and double-submit-disabled primary/cancel/secondary action footers.
    - Adopted `<x-form.card>`, `<x-form.section>`, and `<x-form.actions>` cleanly in `livewire/onboarding/create-company.blade.php` (`ReusableFormPatternsTest`).
81. **Flux Modal Conventions (14.7):**
    - Created `resources/views/components/modal/form.blade.php` (`<x-modal.form>`) standardizing kebab-case `name` (`<module>-modal`), size tokens (`sm`/`md`/`lg`/`xl`/`2xl`/`3xl`), header `title`/`description`, cardless form wrapper (`<x-form.card :card="false">` with auto `<x-validation-summary />`), and modal-close / double-submit-disabled `<x-form.actions>` footer (including optional read-only `:show-submit="false"` mode).
    - Refactored `livewire/roles/form-modal.blade.php` and `livewire/roles/manage-permissions-modal.blade.php` onto `<x-modal.form>` (`FluxModalConventionsTest`).
82. **Reusable Confirmation Dialogs (14.8):**
    - Created `resources/views/components/modal/confirm.blade.php` (`<x-modal.confirm>`) supporting `danger`, `warning`, and `primary` confirmation tones, accessible Flux icons, optional extra details slot, `flux:modal.close` cancel control, and stripped `wire:target` double-submit locking for parameterized Livewire confirm actions.
    - Refactored `delete-role-modal` in `livewire/roles/index.blade.php` onto `<x-modal.confirm>` cleanly (`ConfirmationDialogTest`).
83. **Flash Messages & Contextual Alerts (14.9):**
    - Created `resources/views/components/alert.blade.php` (`<x-alert>`) built on `<flux:callout>` supporting `info`, `success`, `warning`, and `danger` variants, accessible `status`/`alert` ARIA roles, `actions` slot, and optional Alpine `dismissible` controls.
    - Created `resources/views/components/flash-messages.blade.php` (`<x-flash-messages />`) and embedded it inside `layouts/app.blade.php` to automatically display Laravel session flash messages (`success`, `error`, `danger`, `warning`, `info`, `status`) alongside Livewire's persistent `<flux:toast />`.
    - Refactored the onboarding notice banner in `resources/views/dashboard.blade.php` onto `<x-alert variant="warning">` (`FlashMessagesAndAlertsTest`).
84. **Loading & Empty States Suite (14.10):**
    - Created `resources/views/components/empty-state.blade.php` (`<x-empty-state>`), `loading-indicator.blade.php` (`<x-loading-indicator>`), and `loading-overlay.blade.php` (`<x-loading-overlay>`).
    - Upgraded `<x-data-table.empty>` onto `<x-empty-state compact>`, wired `loadingTarget` / `<x-loading-overlay>` into `<x-data-table>`, and wired `<x-loading-indicator>` into `<x-filter-bar>` plus contextual `Clear search` empty states across `roles/index.blade.php` and `memberships/index.blade.php` (`LoadingAndEmptyStatesTest`).
85. **Application Notification Conventions (15.1):**
    - Created `App\Concerns\NotifiesUsers` standardizing UI toast feedback (`notifySuccess()`, `notifyError()`, `notifyWarning()`, `notifyInfo()`) and redirect session flashes (`flashSuccess()`, `flashError()`, `flashWarning()`, `flashInfo()`); adopted across `CompanySwitcher`, `Onboarding\CreateCompany`, `Roles\Index`, `Roles\FormModal`, `Roles\ManagePermissionsModal`, and `Memberships\Index`.
    - Created abstract `App\Notifications\TenantNotification` (`ShouldQueue`, `$this->afterCommit()`, mandatory positive `$companyId`, mail-only channel `['mail']` respecting the 29-table DB freeze, `mailSubject()` company prefixing, and `auditContext()`), verified via `ApplicationNotificationConventionsTest`.
86. **Required Livewire Event Contracts & Dispatchers (15.2):**
    - Created `App\Livewire\LivewireEvents` centralizing constant event names (`COMPANY_SWITCHED`, `ROLE_MODAL_OPEN`, `ROLE_PERMISSIONS_MODAL_OPEN`, `ROLE_LISTING_REFRESH`, `MEMBERSHIP_LISTING_REFRESH`, `DASHBOARD_REFRESH`, `WORK_ORDER_UPDATED`, `INVENTORY_UPDATED`, `INVOICE_UPDATED`) and kebab-case module builders (`openModal()`, `refreshListing()`, `recordSaved()`, `recordDeleted()`, `confirmDelete()`).
    - Created `App\Concerns\DispatchesTenantEvents` trait (`dispatchOpenModal()`, `dispatchRefreshListing()`, `dispatchRecordSaved()`, `dispatchRecordDeleted()`, `dispatchCompanySwitched()`), emitting minimal ID payloads without cross-company snapshot leaks.
    - Adopted cleanly across `Roles\FormModal`, `Roles\Index`, `Roles\ManagePermissionsModal`, `Memberships\Index`, `CompanySwitcher`, and `livewire/roles/index.blade.php` (`LivewireEventsTest`).
87. **Laravel Domain Event & Auto-Discovered Listener Conventions (15.3):**
    - Created `App\Events\TenantDomainEvent` (validating positive `$companyId` and optional `$actorUserId`, exposing `dispatchAfterCommit()` & `auditContext()`) and `App\Listeners\TenantEventListener` (`logEvent()` structured logging convention for Laravel 13 auto-discovered listeners under `app/Listeners/`).
    - Implemented concrete `App\Events\CompanyCreated` + auto-discovered `App\Listeners\LogCompanyCreated`, dispatching `CompanyCreated` post-transaction inside `CompanyOnboardingService::createCompanyForUser()` (`php artisan event:list` & `LaravelEventAndListenerConventionsTest`).
88. **Core Workflow Notifications & Auto-Discovered Listeners (15.4):**
    - Implemented 5 queued `TenantNotification` classes (`CompanyRoleAssignedNotification`, `WorkOrderAssignedNotification`, `WorkOrderCompletedNotification`, `InvoiceIssuedNotification`, `PaymentRecordedNotification`), 5 domain events (`CompanyMembershipRoleAssigned`, `WorkOrderAssigned`, `WorkOrderCompleted`, `InvoiceIssued`, `CustomerPaymentRecorded`), and 5 auto-discovered listeners (`SendCompanyRoleAssignedNotification`, `SendWorkOrderAssignedNotification`, `SendWorkOrderCompletedNotification`, `SendInvoiceIssuedNotification`, `SendPaymentRecordedNotification`).
    - Added tenant-verified `notifyActiveCompanyUser()` and `notifyCustomerEmail()` helpers to `TenantEventListener`, preventing cross-company, inactive-user, or missing-email notification leaks, and wired live `CompanyMembershipRoleAssigned` dispatch inside `CompanyMembershipService::assignRole()` (`WorkflowNotificationsTest`).
89. **Centralized Multi-Tenant Exception Handling (15.5):**
    - Created `App\Exceptions\TenantDomainException` (carrying `$companyId` and `$errorCode`), `App\Exceptions\TenantExceptionHandler` (wired into `bootstrap/app.php` to skip noisy reporting on expected business/security exceptions, return `422` JSON or redirect-with-flash on `DomainException`, and detect SQLSTATE `23000` FK constraint violations), and `App\Concerns\HandlesTenantExceptions` (`runTenantAction()` adopted across `Roles\Index`, `ManagePermissionsModal`, and `Memberships\Index`).
    - Added branded `resources/views/errors/404.blade.php` and `500.blade.php` error pages matching `403.blade.php` (`ExceptionHandlingTest`).

---

## 4. KNOWN ISSUES / ENVIRONMENT OBSERVATIONS

- During roadmap initialization on 2026-12-04, `SHOW TABLES` failed because local MySQL on `127.0.0.1:3306` was not running (`SQLSTATE[HY000] [2002]`). Ensure WAMP MySQL service is started before running database verification commands in upcoming sections.
- `app/Services/ProjectService.php` contains an unused import (`use Pest\Support\Description;`) and minor typos in comments (`Funtion`) in `ProjectRepository.php`; leave reference files intact unless intentionally refactoring, and ensure new Facility Management modules stay clean (Pint + Larastan compliant).

---

## 5. DETAILED PROGRESS TRACKING

### PHASE A — APPLICATION FOUNDATION

#### Section 6.4 — Application Architecture and Folder Structure
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **6.4.1** | Review Existing Application Architecture | `VERIFIED` | `route:list --path=projects` & `ProjectsTest` (5 passed, 26 assertions) verified; confirmed 2026-12-05 |
| **6.4.2** | Define Module Development Conventions | `VERIFIED` | Defined 15-step module conventions, PHPStan Level 7 + Pint rules, and tenant-safe layer rules; confirmed 2026-12-05 |
| **6.4.3** | Review Existing Actions and Concerns Directories | `VERIFIED` | Inspected `app/Actions/`, `app/Livewire/Actions/`, and `app/Concerns/` and mapped usages; confirmed 2026-12-05 |
| **6.4.4** | Establish Naming Conventions | `VERIFIED` | Established naming rules across models, services, repos, Livewire, views, routes, events, modals, permissions; confirmed 2026-12-05 |
| **6.4.5** | Define Responsibilities of Livewire, Services, Repositories and Models | `VERIFIED` | Verified `Projects` Livewire components contain zero direct model queries; confirmed 2026-12-05 |
| **6.4.6** | Establish Reusable Module Folder Conventions | `VERIFIED` | Verified top-level `app/` and `resources/views/` layout and module folder blueprint; confirmed 2026-12-05 |

#### Section 6.5 — Repository Layer
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **6.5.1** | Define Repository Responsibilities | `VERIFIED` | Inspected `ProjectRepository.php` & established Repository query/persistence boundaries; confirmed 2026-12-05 |
| **6.5.2** | Establish Repository Dependency Injection Conventions | `VERIFIED` | Verified `ProjectService` DI & empty `AppServiceProvider::register()`; confirmed 2026-12-05 |
| **6.5.3** | Establish Company-Aware Query Conventions | `VERIFIED` | Verified `company_id` across 20 direct tables, 4 child tables, 5 global/membership tables; confirmed 2026-12-05 |
| **6.5.4** | Establish Search, Filtering and Sorting Conventions | `VERIFIED` | Verified `ProjectRepository` search/filter/sort pattern & locked multi-tenant rules; confirmed 2026-12-05 |
| **6.5.5** | Establish Pagination Query Conventions | `VERIFIED` | Verified `Index.php` & `index.blade.php` pagination lifecycle & clamped `perPage` rules; confirmed 2026-12-05 |

#### Section 6.6 — Service Layer
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **6.6.1** | Define Service Responsibilities | `VERIFIED` | Reviewed `ProjectService.php` & locked Service business-logic/transaction boundaries; confirmed 2026-12-05 |
| **6.6.2** | Establish Service Dependency Injection | `VERIFIED` | Verified Livewire method injection in `Projects\Index` & `FormModal` and locked `boot()` + constructor DI rules; confirmed 2026-12-05 |
| **6.6.3** | Establish CRUD Service Conventions | `VERIFIED` | Standardized CRUD method signatures, `company_id` enforcement, and return types; confirmed 2026-12-05 |
| **6.6.4** | Establish Business Workflow Conventions | `VERIFIED` | Defined explicit workflow methods, ownership guards, server math, and invariants across seeded domain flows; confirmed 2026-12-05 |
| **6.6.5** | Establish Database Transaction Conventions | `VERIFIED` | Verified migration FK `restrictOnDelete`/`cascadeOnDelete` & locked Service transaction/locking rules; confirmed 2026-12-05 |
| **6.6.6** | Establish Service-to-Repository Interaction | `VERIFIED` | Audited `ProjectService` vs `ProjectRepository` & locked top-down DAG + sibling delegation rules; confirmed 2026-12-05 |

#### Section 6.7 — Actions and Concerns
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **6.7.1** | Review Existing Actions Directory | `VERIFIED` | Inspected `CreateNewUser`, `ResetUserPassword`, `Logout`, and `FortifyServiceProvider` wiring; confirmed 2026-12-05 |
| **6.7.2** | Identify Reusable Operations | `VERIFIED` | Audited numbering and monetary schemas across migrations & locked reusable targets; confirmed 2026-12-05 |
| **6.7.3** | Review Existing Concerns | `VERIFIED` | Inspected `PasswordValidationRules`, `ProfileValidationRules`, and their 5 consuming classes; confirmed 2026-12-05 |
| **6.7.4** | Establish When to Use Actions Versus Services | `VERIFIED` | Audited `Services/`, `Actions/`, `Livewire/Actions/`, and `Concerns/` boundary matrix; confirmed 2026-12-05 |
| **6.7.5** | Avoid Unnecessary Abstractions | `VERIFIED` | Audited `composer.json` lean dependency footprint & locked anti-overengineering guardrails; confirmed 2026-12-05 |

---

### PHASE B — AUTHENTICATION, MULTI-TENANCY AND SECURITY

#### Section 7 — Authentication Foundation
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **7.1** | Review Existing Laravel Authentication | `VERIFIED` | Inspected `config/auth.php`, `config/fortify.php`, `FortifyServiceProvider`, routes, and ran `tests/Feature/Auth` (19 passed, 43 assertions); confirmed 2026-12-05 |
| **7.2** | Review User Model Authentication Configuration | `VERIFIED` | Fixed `User.php` PHPDocs/generics & Pint formatting (`phpstan` 0 errors, `pint` & `Auth` tests pass); confirmed 2026-12-05 |
| **7.3** | Verify Registration and Login Workflows | `VERIFIED` | Enforced `isActive()` login guard, active default status, & passed 20 Auth tests (47 assertions) + Pint + PHPStan; confirmed 2026-12-06 |
| **7.4** | Configure Authenticated Application Routes | `VERIFIED` | Verified `routes/web.php`, `settings.php`, `route:list`, Pint, PHPStan, and 19 tests (66 assertions); confirmed 2026-12-06 |
| **7.5** | Review Password Reset and Session Management | `VERIFIED` | Audited `config/session.php`, `config/auth.php`, `ResetUserPassword`, `Logout`, and verified `PasswordResetTest` + `PasswordConfirmationTest` (5 passed, 9 assertions); confirmed 2026-12-06 |

#### Section 8 — Company Context Management
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **8.1** | Understand Company Membership Architecture | `VERIFIED` | Audited `companies`, `users`, `roles`, and `company_memberships` schema/models; confirmed 2026-12-06 |
| **8.2** | Review Company and CompanyMembership Relationships | `VERIFIED` | Cleaned `Company`, `CompanyMembership`, `Role`, `User` & verified Pint, PHPStan (0 errors), and `CompanyMembershipRelationshipsTest` (3 passed); confirmed 2026-12-06 |
| **8.3** | Define Active Company Selection | `VERIFIED` | Locked server-side `active_company_id` session strategy & precedence rules; confirmed 2026-12-08 |
| **8.4** | Implement Company Context Resolution | `VERIFIED` | Built `CompanyMembershipRepository`, `CompanyContextService` (`scoped`), and passed Pint, PHPStan (0 errors), & `CompanyContextResolutionTest` (5 passed); confirmed 2026-12-08 |
| **8.5** | Implement Current Company Access | `VERIFIED` | Added nullable + `require*` accessors on `CompanyContextService` and `InteractsWithCompanyContext` trait with `CurrentCompanyAccessTest` |
| **8.6** | Handle Users Belonging to Multiple Companies | `VERIFIED` | Added multi-company helpers on `CompanyContextService` and `InteractsWithCompanyContext` with `MultipleCompanyMembershipTest` |
| **8.7** | Implement Company Switching | `VERIFIED` | Added `switchCompany()` service API, `CompanySwitcher` Livewire component in sidebar, and `CompanySwitchingTest` |
| **8.8** | Handle Users Without an Active Company | `VERIFIED` | Added `CompanyOnboardingService`, `CreateCompany` Livewire onboarding flow, `needsCompanyOnboarding()`, & `NoActiveCompanyHandlingTest` (confirmed 2026-12-11) |

#### Section 9 — Multi-Tenant Middleware
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **9.1** | Understand Laravel Middleware Execution | `VERIFIED` | Audited `bootstrap/app.php`, `route:list`, & Livewire `PersistentMiddleware` (confirmed 2026-12-11) |
| **9.2** | Create Company Context Middleware | `VERIFIED` | Created `EnsureCompanyContext` middleware & `CompanyContextMiddlewareTest` (confirmed 2026-12-11) |
| **9.3** | Register Middleware | `VERIFIED` | Registered `'company.context'` alias + priority in `bootstrap/app.php` & Livewire `addPersistentMiddleware` (confirmed 2026-12-11) |
| **9.4** | Configure Tenant-Aware Routes | `VERIFIED` | Separated tenant-aware group (`company.context`) in `routes/web.php` & verified via `TenantAwareRoutesTest` (confirmed 2026-12-11) |
| **9.5** | Verify Company Membership Before Resolving Context | `VERIFIED` | Enforced DB re-verification (`resolveFresh`) & route `{company}` verification in `EnsureCompanyContext` (confirmed 2026-12-11) |
| **9.6** | Handle Unauthorized Company Access | `VERIFIED` | Added `UnauthorizedCompanyAccessException`, custom 403 page, tampering guards, & structured audit logging (`UnauthorizedCompanyAccessTest`) (confirmed 2026-12-11) |
| **9.7** | Test Tenant Context Across Livewire Requests | `VERIFIED` | Verified consecutive Livewire actions + real HTTP `default-livewire.update` persistent middleware tests (`LivewireTenantContextTest`) (confirmed 2026-12-12) |

#### Section 10 — Roles and Permissions
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **10.1** | Review Roles and Permissions Schema | `VERIFIED` | Audited `roles`, `permissions`, `role_permissions`, & `company_memberships` schema/models/seeds (confirmed 2026-12-12) |
| **10.2** | Understand Role-Permission Relationships | `VERIFIED` | Typed & wired `Role`, `Permission`, and `RolePermission` relationships with `RolePermissionRelationshipsTest` (confirmed 2026-12-12) |
| **10.3** | Define MVP Role Structure | `VERIFIED` | Created `CompanyRole` enum, `RoleSeeder`, `Role` helpers, & `MvpRoleStructureTest` (confirmed 2026-12-12) |
| **10.4** | Implement Role Management | `VERIFIED` | Added `RoleRepository`, `RoleService`, `Roles\Index`, `Roles\FormModal`, `/roles` route, & `RoleManagementTest` (confirmed 2026-12-12) |
| **10.5** | Implement Permission Management | `VERIFIED` | Added `SystemPermission` enum, `PermissionSeeder`, `PermissionRepository`, `PermissionService`, `ManagePermissionsModal`, & `PermissionManagementTest` (confirmed 2026-12-12) |
| **10.6** | Assign Roles to Company Memberships | `VERIFIED` | Added `CompanyMembershipService`, `Memberships\Index` (`/members`), escalation/last-owner guards, & `CompanyMembershipRoleAssignmentTest` (confirmed 2026-12-12) |
| **10.7** | Implement Permission Checking | `VERIFIED` | Added `role.permissions` eager loading, `CompanyContextService`/`Role` permission helpers, `Gate::after`, `can:roles.manage`, & `PermissionCheckingTest` (confirmed 2026-12-13) |
| **10.8** | Configure Role-Based Navigation | `VERIFIED` | Added `NavigationService`, permission-filtered `sidebar.blade.php`, & `RoleBasedNavigationTest` (confirmed 2026-12-13) |

#### Section 11 — Policies and Access Control
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **11.1** | Understand Laravel Authorization | `VERIFIED` | Audited `Gate`, Livewire `AuthorizesRequests`, & Laravel 13 Policy discovery (confirmed 2026-12-13) |
| **11.2** | Create Authorization Policies | `VERIFIED` | Created `AuthorizesTenantResources` trait & 19 auto-discovered Policies in `app/Policies/` with `AuthorizationPoliciesDiscoveryTest` (confirmed 2026-12-13) |
| **11.3** | Implement Company-Level Access Checks | `VERIFIED` | Hardened active user/membership/company guards in `AuthorizesTenantResources`, added `CompanyPolicy::switch`/`manageSettings`, & `CompanyLevelAccessChecksTest` (confirmed 2026-12-14) |
| **11.4** | Implement Record-Level Access Checks | `VERIFIED` | Added parent-derived & parent-child consistency checks in `AuthorizesTenantResources`, 8 child/ledger Policies (27 total), & `RecordLevelAccessChecksTest` (confirmed 2026-12-14) |
| **11.5** | Secure Livewire Actions | `VERIFIED` | Wired Policy `$this->authorize(...)` + `#[Locked]` properties across all custom Livewire actions with `LivewireActionAuthorizationTest` (confirmed 2026-12-15) |
| **11.6** | Secure Delete and Update Operations | `VERIFIED` | Hardened RBAC, append-only inventory ledger, and finalized financial/work-order update/delete Policy guards (`SecureDeleteAndUpdatePoliciesTest`) (confirmed 2026-12-15) |
| **11.7** | Test Cross-Company Data Access Prevention | `VERIFIED` | Verified full 25-model tenant Policy matrix, dual-company switch isolation, HTTP tampering, & Livewire cross-tenant attacks (`CrossCompanyDataAccessPreventionTest`) (confirmed 2026-12-15) |

---

### PHASE C — SHARED APPLICATION INFRASTRUCTURE

#### Section 12 — Validation Strategy
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **12.1** | Review Existing Livewire Validation | `VERIFIED` | Audited all Livewire components, validation Concerns, & Blade error rendering (confirmed 2026-12-15) |
| **12.2** | Establish Validation Rules and Messages | `VERIFIED` | Created `ValidatesTenantForms` concern & adopted across `CreateCompany`, `Roles\FormModal`, & `Memberships\Index` (`ValidationRulesAndMessagesTest`) (confirmed 2026-12-15) |
| **12.3** | Handle Create and Update Validation | `VERIFIED` | Added mode-switching rules, `uniqueRule`, & modal lifecycle reset helpers in `ValidatesTenantForms` + `Roles\FormModal` (`CreateAndUpdateValidationTest`) (confirmed 2026-12-15) |
| **12.4** | Implement Company-Aware Unique Validation | `VERIFIED` | Added `resolveValidationCompanyId()` & `companyUniqueRule()` in `ValidatesTenantForms` + composite document attributes (`CompanyAwareUniqueValidationTest`) (confirmed 2026-12-15) |
| **12.5** | Validate Related Records | `VERIFIED` | Added `existsRule()`, `companyExistsRule()`, `companyRelatedRecordRules()`, `companyChildRecordRules()`, & `companyMemberUserRules()` + `Memberships\Index` adoption (`RelatedRecordsValidationTest`) (confirmed 2026-12-15) |
| **12.6** | Implement File Validation | `VERIFIED` | Added `imageFileRules()`, `documentFileRules()`, `multipleFilesRules()`, & friendly file messages/attributes (`FileValidationTest`) (confirmed 2026-12-15) |
| **12.7** | Standardize Validation Error Display | `VERIFIED` | Created `<x-validation-summary />`, added `<flux:error>` + error borders on raw `<select>` / checkbox groups & summary banners across forms (`ValidationErrorDisplayTest`) (confirmed 2026-12-15) |

#### Section 13 — File Upload and Storage
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **13.1** | Review Laravel Filesystem Configuration | `VERIFIED` | Audited `config/filesystems.php`, `.env`, `public/storage`, `ProjectService`, & Livewire temp upload config (confirmed 2026-12-15) |
| **13.2** | Configure Public and Private Storage | `VERIFIED` | Configured explicit `private` & `public` disks in `config/filesystems.php`, linked `public/storage`, & created `TenantStorageService` (`PublicAndPrivateStorageTest`) (confirmed 2026-12-15) |
| **13.3** | Configure Livewire File Uploads | `VERIFIED` | Published `config/livewire.php`, hardened temp disk (`private`), MIME/size rules, signed throttle middleware, & raster-only `preview_mimes` (`LivewireFileUploadConfigTest`) (confirmed 2026-12-15) |
| **13.4** | Implement Image Upload and Validation | `VERIFIED` | Extended `TenantStorageService` with `validateImage()`, `storeImage()`, `storeImages()`, hashed filenames, & directory guards (`ImageUploadAndValidationTest`) (confirmed 2026-12-15) |
| **13.5** | Implement File Replacement and Deletion | `VERIFIED` | Added `validateDocument()`, `storeDocument()`, `replaceImage()`, `replaceDocument()`, `deleteFile()`, `deleteFiles()`, & `deleteFileAfterCommit()` (`FileReplacementAndDeletionTest`) (confirmed 2026-12-15) |
| **13.6** | Organize Files by Company and Module | `VERIFIED` | Standardized `companies/{company_id}/{module}/{scope?}` paths, ownership assertions, & company-scoped store/replace/delete methods (`CompanyModuleFileOrganizationTest`) (confirmed 2026-12-15) |
| **13.7** | Secure Private Document Access | `VERIFIED` | Added `PrivateDocumentController`, `tenant.documents.show` route, module permission mapping, cross-company `403` audit guards, & `no-store`/`nosniff` streaming headers (`SecurePrivateDocumentAccessTest`) (confirmed 2026-12-16) |

#### Section 14 — Common UI Components
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **14.1** | Establish Common Application Layouts | `VERIFIED` | Standardized `layouts/app.blade.php` (`maxWidth`/`padded` container), `@auth`-guarded `layouts/app/sidebar.blade.php`, & added `layouts/print.blade.php` (`ApplicationLayoutsTest`) (confirmed 2026-12-16) |
| **14.2** | Configure Sidebar Navigation | `VERIFIED` | Added 6-group SaaS module navigation manifest + `homeRoute()` in `NavigationService` and replaced starter external links with workspace `Settings` in `sidebar.blade.php` (`SidebarNavigationConfigurationTest`) (confirmed 2026-12-17) |
| **14.3** | Implement Reusable Page Headers | `VERIFIED` | Created `<x-page-header />` (`title`, `description`, `backHref`, `badge`, `actions`, `separator`) & adopted across Roles, Memberships, & Company Onboarding (`ReusablePageHeaderTest`) (confirmed 2026-12-17) |
| **14.4** | Implement Reusable Data Tables | `VERIFIED` | Created `<x-data-table>` component suite (`index`, `head`, `th`, `body`, `row`, `td`, `empty`) & adopted in Roles and Memberships tables (`ReusableDataTableTest`) (confirmed 2026-12-17) |
| **14.5** | Implement Search and Filter Interfaces | `VERIFIED` | Created `<x-filter-bar>` & `<x-filter-bar.chip>`, added `resetFilters()` to `Roles\Index` & `Memberships\Index`, and adopted across both views (`SearchAndFilterInterfaceTest`) (confirmed 2026-12-17) |
| **14.6** | Implement Reusable Form Patterns | `VERIFIED` | Created `<x-form.card>`, `<x-form.section>`, & `<x-form.actions>` and adopted across `onboarding/create-company.blade.php` (`ReusableFormPatternsTest`) (confirmed 2026-12-17) |
| **14.7** | Implement Flux Modal Conventions | `VERIFIED` | Created `<x-modal.form>` standardizing modal sizes, headers, validation summary, & actions footer; refactored Roles & Permissions modals (`FluxModalConventionsTest`) (confirmed 2026-12-17) |
| **14.8** | Implement Confirmation Dialogs | `VERIFIED` | Created `<x-modal.confirm>` supporting `danger`/`warning`/`primary` tones & `wire:target` locking; refactored `delete-role-modal` (`ConfirmationDialogTest`) (confirmed 2026-12-17) |
| **14.9** | Implement Flash Messages and Alerts | `VERIFIED` | Created `<x-alert>` & `<x-flash-messages />`, wired into `layouts/app.blade.php`, & refactored `dashboard.blade.php` warning alert (`FlashMessagesAndAlertsTest`) (confirmed 2026-12-17) |
| **14.10** | Implement Loading and Empty States | `VERIFIED` | Created `<x-empty-state>`, `<x-loading-indicator>`, & `<x-loading-overlay>`; wired into `<x-data-table>`, `<x-filter-bar>`, & Roles/Memberships empty states (`LoadingAndEmptyStatesTest`) (confirmed 2026-12-17) |

#### Section 15 — Notifications, Events and Error Handling
| ID | Subsection | Status | Notes / Verification |
|---|---|---|---|
| **15.1** | Establish Application Notification Conventions | `VERIFIED` | Created `NotifiesUsers` trait (adopted across 6 Livewire components) & abstract `TenantNotification` base class (`ShouldQueue`, `afterCommit`, mail-only under 29-table freeze) (`ApplicationNotificationConventionsTest`) (confirmed 2026-12-17) |
| **15.2** | Implement Required Livewire Events | `VERIFIED` | Created `LivewireEvents` constants/builders & `DispatchesTenantEvents` trait; adopted across `Roles`, `Memberships`, & `CompanySwitcher` (`LivewireEventsTest`) (confirmed 2026-12-17) |
| **15.3** | Establish Laravel Event and Listener Conventions | `VERIFIED` | Created `TenantDomainEvent`, `TenantEventListener`, `CompanyCreated`, & `LogCompanyCreated` auto-discovered in `app/Listeners/`, wired into `CompanyOnboardingService` (`LaravelEventAndListenerConventionsTest`) (confirmed 2026-12-18) |
| **15.4** | Implement Notifications for Important Workflows | `VERIFIED` | Added 5 queued workflow notifications, events, & tenant-verified listeners (role assignment, work order assigned/completed, invoice issued, payment recorded) + live `CompanyMembershipService` integration (`WorkflowNotificationsTest`) (confirmed 2026-12-18) |
| **15.5** | Establish Exception Handling | `VERIFIED` | Added `TenantDomainException`, `TenantExceptionHandler` (`bootstrap/app.php`), `HandlesTenantExceptions`, & `404`/`500` views (`ExceptionHandlingTest`) (confirmed 2026-12-18) |
| **15.6** | Configure Application Logging | `VERIFIED` | Added rotating `tenant`/`security`/`queue` channels (`config/logging.php`), `TenantLogService` redaction & shared request/tenant context across security & event boundaries (`ApplicationLoggingTest`) (confirmed 2026-12-18) |
| **15.7** | Standardize User-Facing Error Messages | `VERIFIED` | Added `TenantErrorCode` catalog, trace-scrubbing `TenantExceptionHandler::safeMessage()`, `<x-error-page>` + `403`/`404`/`419`/`429`/`500`/`503` error views (`UserFacingErrorMessagesTest`) (confirmed 2026-12-19) |

---

### PHASE D — CORE BUSINESS MODULES

- **16.1** Company and Membership Management: `IMPLEMENTED` *(Completed 15-point module slice: `UserRepository`, `CompanyRepository`, `CompanyService`, `CompanyMembershipRepository`, `CompanyMembershipService`, `CompanyMembershipPolicy`, `Companies\Settings` (`company.settings`), `Memberships\FormModal` & `Memberships\Index` (`addMember`, status toggle, confirm removal, status/role filters, allowlisted sorting), `CompanyAndMembershipManagementTest`; awaiting confirmation)*
- **16.2** Customer Management: `NOT STARTED`
- **16.3** Service Location Management: `NOT STARTED`
- **16.4** Service Management: `NOT STARTED`
- **16.5** Asset Management: `NOT STARTED`
- **16.6** Inventory Management: `NOT STARTED`
- **16.7** Quotation Management: `NOT STARTED`
- **16.8** Work Order Management: `NOT STARTED`
- **16.9** Work Order Assignments: `NOT STARTED`
- **16.10** Service Reports: `NOT STARTED`
- **16.11** Work Order Materials: `NOT STARTED`

---

### PHASE E — FINANCIAL MODULES

- **Section 17 — Invoice Management (17.1 – 17.7):** `NOT STARTED`
- **Section 18 — Customer Payments (18.1 – 18.5):** `NOT STARTED`
- **Section 19 — Vendor Management (19.1 – 19.4):** `NOT STARTED`
- **Section 20 — Purchase Order Management (20.1 – 20.5):** `NOT STARTED`
- **Section 21 — Purchase Receiving (21.1 – 21.5):** `NOT STARTED`
- **Section 22 — Vendor Invoices and Payments (22.1 – 22.5):** `NOT STARTED`
- **Section 23 — Expense Management (23.1 – 23.5):** `NOT STARTED`

---

### PHASE F — BUSINESS WORKFLOW INTEGRATION

- **Section 24 — End-to-End Business Workflows (24.1 – 24.13):** `NOT STARTED`
- **Section 25 — Database Transaction Management (25.1 – 25.7):** `NOT STARTED`

---

### PHASE G — DASHBOARD AND REPORTING

- **Section 26 — Dashboard (26.1 – 26.9):** `NOT STARTED`
- **Section 27 — Reporting (27.1 – 27.9):** `NOT STARTED`

---

### PHASE H — TESTING, SECURITY AND DEPLOYMENT

- **Section 28 — Automated Testing (28.1 – 28.11):** `NOT STARTED`
- **Section 29 — Security Verification (29.1 – 29.9):** `NOT STARTED`
- **Section 30 — Performance Optimization (30.1 – 30.8):** `NOT STARTED`
- **Section 31 — Deployment Preparation (31.1 – 31.10):** `NOT STARTED`

---

## 6. VERIFICATION LOG & NEXT STEP

| Date | Section | Verification Command / Method | Result |
|---|---|---|---|
| Pre-2026-12-04 | 6.1, 6.2, 6.3 | Schema audit, `php artisan db:table`, `php artisan db:seed`, model relationship checks | `VERIFIED` |
| 2026-12-05 | 6.4.1 | `php artisan route:list --path=projects`, `php artisan test tests/Feature/ProjectsTest.php` (5 passed, 26 assertions) | `VERIFIED` |
| 2026-12-05 | 6.4.2 | Verified `pint.json` (`laravel` preset) & `phpstan.neon` (`level: 7`), logged module conventions | `VERIFIED` |
| 2026-12-05 | 6.4.3 | Verified `app/Actions/`, `app/Livewire/Actions/`, `app/Concerns/` file inventory & call sites | `VERIFIED` |
| 2026-12-05 | 6.4.4 | Verified existing layer file naming across `app/` & `resources/views/livewire/` | `VERIFIED` |
| 2026-12-05 | 6.4.5 | Verified `Projects\Index` & `FormModal` delegate exclusively to `ProjectService` | `VERIFIED` |
| 2026-12-05 | 6.4.6 | Verified top-level `app/` & `resources/views/` layout matches blueprint | `VERIFIED` |
| 2026-12-05 | 6.5.1 | Reviewed `app/Repositories/ProjectRepository.php` & locked Repository responsibility boundaries | `VERIFIED` |
| 2026-12-05 | 6.5.2 | Verified constructor DI in `ProjectService` & zero manual bindings in `AppServiceProvider` | `VERIFIED` |
| 2026-12-05 | 6.5.3 | Audited `database/migrations/2026_11_16_*.php` `company_id` & composite indexes; locked scoping rules | `VERIFIED` |
| 2026-12-05 | 6.5.4 | Verified `ProjectRepository` search/filter/sort conventions & multi-tenant closure grouping | `VERIFIED` |
| 2026-12-05 | 6.5.5 | Verified `Projects\Index` & `index.blade.php` pagination hooks and query conventions | `VERIFIED` |
| 2026-12-05 | 6.6.1 | Reviewed `app/Services/ProjectService.php` & locked Service layer responsibility rules | `VERIFIED` |
| 2026-12-05 | 6.6.2 | Verified `ProjectService` method injection points across `Projects` Livewire components | `VERIFIED` |
| 2026-12-05 | 6.6.3 | Reviewed `ProjectService` CRUD methods & standardized multi-tenant CRUD conventions | `VERIFIED` |
| 2026-12-05 | 6.6.4 | Verified seeded domain workflow chains in `DatabaseSeeder.php` & locked workflow rules | `VERIFIED` |
| 2026-12-05 | 6.6.5 | Verified foreign-key delete constraints across migrations & locked transaction/locking rules | `VERIFIED` |
| 2026-12-05 | 6.6.6 | Audited `ProjectService` repository delegation vs direct model calls; locked interaction DAG | `VERIFIED` |
| 2026-12-05 | 6.7.1 | Verified `app/Actions/Fortify/`, `app/Livewire/Actions/`, and `FortifyServiceProvider` bindings | `VERIFIED` |
| 2026-12-05 | 6.7.2 | Verified document-number & financial schemas across migrations for shared helpers | `VERIFIED` |
| 2026-12-05 | 6.7.3 | Verified `app/Concerns/` traits and all 5 consuming Actions/Livewire classes | `VERIFIED` |
| 2026-12-05 | 6.7.4 | Verified `Services/`, `Actions/`, `Livewire/Actions/`, and `Concerns/` boundaries | `VERIFIED` |
| 2026-12-05 | 6.7.5 | Verified lean `composer.json` baseline & locked anti-overengineering rules (Phase A complete) | `VERIFIED` |
| 2026-12-05 | 7.1 | Verified `config/auth.php`, `config/fortify.php`, routes, and `tests/Feature/Auth` (19 passed, 43 assertions) | `VERIFIED` |
| 2026-12-05 | 7.2 | Verified `User.php` auth config, added PHPDoc generics, passed Pint + PHPStan (0 errors) + Auth tests | `VERIFIED` |
| 2026-12-06 | 7.3 | Verified `Fortify::authenticateUsing` active status enforcement, Pint, PHPStan, & 20 Auth tests | `VERIFIED` |
| 2026-12-06 | 7.4 | Verified `routes/web.php`, `route:list`, Pint, PHPStan, & 19 Dashboard/Project/Settings tests | `VERIFIED` |
| 2026-12-06 | 7.5 | Audited `config/session.php`, `config/auth.php`, & verified `PasswordResetTest` + `PasswordConfirmationTest` (5 passed, 9 assertions) | `VERIFIED` |
| 2026-12-06 | 8.1 | Audited `companies` & `company_memberships` migrations and multi-company architecture | `VERIFIED` |
| 2026-12-06 | 8.2 | Cleaned `Company`/`CompanyMembership`/`Role`/`User` models; passed Pint, PHPStan (0 errors), & `CompanyMembershipRelationshipsTest` (3 passed) | `VERIFIED` |
| 2026-12-08 | 8.3 | Verified `config/session.php` & `company_memberships` schema; locked Active Company Selection design | `VERIFIED` |
| 2026-12-08 | 8.4 | Passed Pint, PHPStan (0 errors), & `CompanyContextResolutionTest` (5 passed, 22 assertions) | `VERIFIED` |
| 2026-12-08 | 8.5 | Passed Pint, PHPStan (0 errors), & `CurrentCompanyAccessTest` + `CompanyContextResolutionTest` (8 passed, 37 assertions) | `VERIFIED` |
| 2026-12-08 | 8.6 | Passed Pint, PHPStan (0 errors), & `MultipleCompanyMembershipTest` + context tests (12 passed, 59 assertions) | `VERIFIED` |
| 2026-12-10 | 8.7 | Passed Pint, PHPStan (0 errors), & `CompanySwitchingTest` + context + `DashboardTest` (20 passed, 94 assertions) | `VERIFIED` |
| 2026-12-11 | 8.8 | Cleared stale caches; passed Pint, PHPStan (0 errors), & `NoActiveCompanyHandlingTest` + context + `DashboardTest` (25 passed, 125 assertions) | `VERIFIED` |
| 2026-12-11 | 9.1 | Audited Laravel 13 middleware stack (`bootstrap/app.php`, `route:list`) & Livewire `PersistentMiddleware` | `VERIFIED` |
| 2026-12-11 | 9.2 | Passed Pint, PHPStan (0 errors), & `CompanyContextMiddlewareTest` + Section 8 suite (14 passed, 72 assertions) | `VERIFIED` |
| 2026-12-11 | 9.3 | Passed Pint, PHPStan (0 errors), & `CompanyContextMiddlewareTest` + context + `DashboardTest` (18 passed, 82 assertions) | `VERIFIED` |
| 2026-12-11 | 9.4 | Separated route tiers; `route:list`, Pint, PHPStan (0 errors), & full Pest suite passed (75 passed, 281 assertions) | `VERIFIED` |
| 2026-12-11 | 9.5 | Passed Pint, PHPStan (0 errors), & middleware + context tests (25 passed, 121 assertions) | `VERIFIED` |
| 2026-12-11 | 9.6 | Passed Pint, PHPStan (0 errors), & `UnauthorizedCompanyAccessTest` + middleware suite (19 passed, 84 assertions) | `VERIFIED` |
| 2026-12-12 | 9.7 | Passed Pint, PHPStan (0 errors across Sec 7–9), & full Pest suite (85 passed, 324 assertions) | `VERIFIED` |
| 2026-12-12 | 10.1 | Audited `roles`, `permissions`, `role_permissions`, `company_memberships`, & `DatabaseSeeder.php` | `VERIFIED` |
| 2026-12-12 | 10.2 | Passed Pint, PHPStan (0 errors), & RBAC relationship tests (7 passed, 25 assertions) | `VERIFIED` |
| 2026-12-12 | 10.3 | Passed Pint, PHPStan (0 errors), & `MvpRoleStructureTest` + relationship/onboarding tests (12 passed, 74 assertions) | `VERIFIED` |
| 2026-12-12 | 10.4 | Passed Pint, PHPStan (0 errors), & `RoleManagementTest` + RBAC tests (14 passed, 75 assertions) | `VERIFIED` |
| 2026-12-12 | 10.5 | Passed Pint, PHPStan (0 errors), & `PermissionManagementTest` + RBAC tests (16 passed, 84 assertions) | `VERIFIED` |
| 2026-12-12 | 10.6 | Passed Pint, PHPStan (0 errors), & `CompanyMembershipRoleAssignmentTest` + RBAC tests (18 passed, 90 assertions) | `VERIFIED` |
| 2026-12-13 | 10.7 | Passed Pint, PHPStan (0 errors), & `PermissionCheckingTest` + RBAC/Livewire tests (21 passed, 98 assertions) | `VERIFIED` |
| 2026-12-13 | 10.8 | Passed Pint, PHPStan (0 errors across Sec 7–10), & full Pest suite (112 passed, 471 assertions) | `VERIFIED` |
| 2026-12-13 | 11.1 | Audited Laravel 13 `Gate`, Policy auto-discovery, & Livewire `AuthorizesRequests` | `VERIFIED` |
| 2026-12-13 | 11.2 | Passed Pint, PHPStan (0 errors), & `AuthorizationPoliciesDiscoveryTest` + permission tests (6 passed, 49 assertions) | `VERIFIED` |
| 2026-12-14 | 11.3 | Passed Pint, PHPStan (0 errors), & `CompanyLevelAccessChecksTest` + policy tests (9 passed, 83 assertions) | `VERIFIED` |
| 2026-12-14 | 11.4 | Passed Pint, PHPStan (0 errors), & `RecordLevelAccessChecksTest` + policy suite (8 passed, 96 assertions) | `VERIFIED` |
| 2026-12-15 | 11.5 | Passed Pint, PHPStan (0 errors), & `LivewireActionAuthorizationTest` + Livewire RBAC suite (27 passed, 138 assertions) | `VERIFIED` |
| 2026-12-15 | 11.6 | Passed Pint, PHPStan (0 errors), & `SecureDeleteAndUpdatePoliciesTest` + policy suite (22 passed, 167 assertions) | `VERIFIED` |
| 2026-12-15 | 11.7 | Passed Pint, PHPStan (0 errors across Phase B), & full Pest suite (130 passed, 719 assertions) — Phase B complete | `VERIFIED` |
| 2026-12-15 | 12.1 | Audited Livewire validation patterns & Blade error display across components | `VERIFIED` |
| 2026-12-15 | 12.2 | Passed Pint, PHPStan (0 errors), & `ValidationRulesAndMessagesTest` + form suite (15 passed, 109 assertions) | `VERIFIED` |
| 2026-12-15 | 12.3 | Passed Pint, PHPStan (0 errors), & `CreateAndUpdateValidationTest` + role/validation suite (12 passed, 96 assertions) | `VERIFIED` |
| 2026-12-15 | 12.4 | Passed Pint, PHPStan (0 errors), & `CompanyAwareUniqueValidationTest` + validation suite (6 passed, 74 assertions) | `VERIFIED` |
| 2026-12-15 | 12.5 | Passed Pint, PHPStan (0 errors), & `RelatedRecordsValidationTest` + validation suite (12 passed, 118 assertions) | `VERIFIED` |
| 2026-12-15 | 12.6 | Passed Pint, PHPStan (0 errors), & `FileValidationTest` + validation suite (10 passed, 125 assertions) | `VERIFIED` |
| 2026-12-15 | 12.7 | Passed Pint, PHPStan (0 errors), & full Pest suite (142 passed, 874 assertions) — Section 12 complete | `VERIFIED` |
| 2026-12-15 | 13.1 | Audited `config/filesystems.php`, `.env`, `public/storage`, `ProjectService`, & Livewire temp upload defaults | `VERIFIED` |
| 2026-12-15 | 13.2 | Passed Pint, PHPStan (0 errors), `storage:link` junction check, & `PublicAndPrivateStorageTest` (2 passed, 24 assertions) | `VERIFIED` |
| 2026-12-15 | 13.3 | Passed Pint, PHPStan (0 errors), & `LivewireFileUploadConfigTest` + upload/project suite (11 passed, 97 assertions) | `VERIFIED` |
| 2026-12-15 | 13.4 | Passed Pint, PHPStan (0 errors), & `ImageUploadAndValidationTest` + upload/storage suite (9 passed, 87 assertions) | `VERIFIED` |
| 2026-12-15 | 13.5 | Passed Pint, PHPStan (0 errors), & `FileReplacementAndDeletionTest` + storage suite (10 passed, 77 assertions) | `VERIFIED` |
| 2026-12-15 | 13.6 | Passed Pint, PHPStan (0 errors), & `CompanyModuleFileOrganizationTest` + storage suite (13 passed, 101 assertions) | `VERIFIED` |
| 2026-12-16 | 13.7 | Passed Pint, PHPStan (0 errors), & full Pest suite (158 passed, 1001 assertions) — Section 13 complete | `VERIFIED` |
| 2026-12-16 | 14.1 | Passed Pint & `ApplicationLayoutsTest` + layout/UI suite (15 passed, 99 assertions) | `VERIFIED` |
| 2026-12-17 | 14.2 | Passed Pint, PHPStan (0 errors), & `SidebarNavigationConfigurationTest` + navigation suite (11 passed, 61 assertions) | `VERIFIED` |
| 2026-12-17 | 14.3 | Passed Pint & `ReusablePageHeaderTest` + page header/UI suite (19 passed, 143 assertions) | `VERIFIED` |
| 2026-12-17 | 14.4 | Passed Pint & `ReusableDataTableTest` + data table/UI suite (19 passed, 132 assertions) | `VERIFIED` |
| 2026-12-17 | 14.5 | Passed Pint, PHPStan (0 errors), & `SearchAndFilterInterfaceTest` + UI suite (15 passed, 120 assertions) | `VERIFIED` |
| 2026-12-17 | 14.6 | Passed Pint & `ReusableFormPatternsTest` + form/UI suite (13 passed, 151 assertions) | `VERIFIED` |
| 2026-12-17 | 14.7 | Passed Pint & `FluxModalConventionsTest` + modal/UI suite (19 passed, 135 assertions) | `VERIFIED` |
| 2026-12-17 | 14.8 | Passed Pint & `ConfirmationDialogTest` + modal/policy suite (15 passed, 124 assertions) | `VERIFIED` |
| 2026-12-17 | 14.9 | Passed Pint & `FlashMessagesAndAlertsTest` + layout/dashboard suite (15 passed, 98 assertions) | `VERIFIED` |
| 2026-12-17 | 14.10 | Passed Pint & full Pest suite (179 passed, 1230 assertions) — Section 14 complete | `VERIFIED` |
| 2026-12-17 | 15.1 | Passed Pint, PHPStan (0 errors), & `ApplicationNotificationConventionsTest` + UI/company/RBAC suite (25 passed, 138 assertions) | `VERIFIED` |
| 2026-12-17 | 15.2 | Passed Pint, PHPStan (0 errors), & `LivewireEventsTest` + RBAC/switcher suite (21 passed, 141 assertions) | `VERIFIED` |
| 2026-12-18 | 15.3 | Passed `event:list`, Pint, PHPStan (0 errors), & `LaravelEventAndListenerConventionsTest` + onboarding/events suite (13 passed, 79 assertions) | `VERIFIED` |
| 2026-12-18 | 15.4 | Passed `event:list`, Pint, PHPStan (0 errors), & `WorkflowNotificationsTest` + notification/RBAC suite (11 passed, 51 assertions) | `VERIFIED` |
| 2026-12-18 | 15.5 | Passed Pint, PHPStan (0 errors), & `ExceptionHandlingTest` + RBAC/access suite (22 passed, 111 assertions) | `VERIFIED` |
| 2026-12-18 | 15.6 | Passed Pint, PHPStan (0 errors), & `ApplicationLoggingTest` + security/event logging suite (22 passed, 204 assertions) | `VERIFIED` |
| 2026-12-18 | 15.7 | Passed Pint, PHPStan (0 errors across Phase C), & full Pest suite (`201 passed, 1415 assertions`) | `VERIFIED` |
| 2026-12-19 | 16.1 | Passed Pint, PHPStan (0 errors), & `CompanyAndMembershipManagementTest` + RBAC/UI suite (36 passed, 350 assertions) | `IMPLEMENTED` |

- **Current Active Subsection:** **Section 16.1 — Company and Membership Management**
- **Next Recommended Development Step:** Confirm **16.1**, then proceed to **Section 16.2 — Customer Management (`customers`)**.
- **Awaiting User Command:** Reply with `NEXT` or `CONTINUE` after reviewing 16.1.
