<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyContextService;
use App\Services\TenantStorageService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurePrivateDocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_onboarding_users_cannot_access_private_documents(): void
    {
        Storage::fake('private');

        $storage = app(TenantStorageService::class);
        $company = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);
        $invoicePath = $storage->storeCompanyDocument(
            UploadedFile::fake()->create('inv.pdf', 60, 'application/pdf'),
            $company->id,
            'invoices',
            10,
        );

        $url = (string) $storage->privateDocumentUrl($invoicePath);

        $this->get($url)->assertRedirect(route('login'));

        $noCompanyUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($noCompanyUser);

        $this->get($url)->assertRedirect(route('company.onboarding'));
    }

    public function test_authorized_members_can_stream_and_download_private_documents_with_security_headers(): void
    {
        $this->seed(PermissionSeeder::class);
        Storage::fake('private');

        $owner = User::factory()->create(['status' => 'active']);
        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $company = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $storage = app(TenantStorageService::class);
        $invoicePath = $storage->storeCompanyDocument(
            UploadedFile::fake()->create('invoice-101.pdf', 80, 'application/pdf'),
            $company->id,
            'invoices',
            101,
        );

        $this->actingAs($owner);

        // Inline view
        $inlineResponse = $this->get((string) $storage->privateDocumentUrl($invoicePath));
        $inlineResponse->assertOk();
        $this->assertStringStartsWith('inline;', (string) $inlineResponse->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $inlineResponse->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $inlineResponse->headers->get('Cache-Control'));

        // Explicit download
        $downloadResponse = $this->get((string) $storage->privateDocumentUrl($invoicePath, download: true));
        $downloadResponse->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $downloadResponse->headers->get('X-Content-Type-Options'));
    }

    public function test_cross_company_access_module_permissions_and_traversal_are_blocked(): void
    {
        $this->seed(PermissionSeeder::class);
        Storage::fake('private');

        $owner = User::factory()->create(['status' => 'active']);
        $tech = User::factory()->create(['status' => 'active']);

        $ownerRole = Role::query()->where('slug', CompanyRole::Owner->value)->firstOrFail();
        $techRole = Role::query()->where('slug', CompanyRole::Technician->value)->firstOrFail();

        $companyA = Company::create(['name' => 'Alpha Facilities', 'status' => 'active']);
        $companyB = Company::create(['name' => 'Beta Facilities', 'status' => 'active']);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $companyB->id,
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        CompanyMembership::create([
            'company_id' => $companyA->id,
            'user_id' => $tech->id,
            'role_id' => $techRole->id,
            'status' => 'active',
        ]);

        $storage = app(TenantStorageService::class);
        $companyAInvoice = $storage->storeCompanyDocument(
            UploadedFile::fake()->create('inv-a.pdf', 50, 'application/pdf'),
            $companyA->id,
            'invoices',
            1,
        );
        $companyAReportPhoto = $storage->storeCompanyImage(
            UploadedFile::fake()->image('report.png', 200, 200),
            $companyA->id,
            'service-reports',
            5,
        );
        $companyBInvoice = $storage->storeCompanyDocument(
            UploadedFile::fake()->create('inv-b.pdf', 50, 'application/pdf'),
            $companyB->id,
            'invoices',
            2,
        );
        $unmappedFile = "companies/{$companyA->id}/internal-secrets/1/notes.pdf";
        $storage->privateDisk()->put($unmappedFile, 'secret');

        // Multi-company owner in Company A cannot read Company B's private invoice.
        $this->actingAs($owner);
        app(CompanyContextService::class)->switchCompany($companyA->id, $owner);

        $this->get((string) $storage->privateDocumentUrl($companyAInvoice))->assertOk();
        $this->get((string) $storage->privateDocumentUrl($companyBInvoice))->assertForbidden();

        // After switching context to Company B, access flips cleanly.
        app(CompanyContextService::class)->switchCompany($companyB->id, $owner);
        $this->get((string) $storage->privateDocumentUrl($companyBInvoice))->assertOk();
        $this->get((string) $storage->privateDocumentUrl($companyAInvoice))->assertForbidden();

        // Unmapped module directories fail closed.
        app(CompanyContextService::class)->switchCompany($companyA->id, $owner);
        $this->get((string) $storage->privateDocumentUrl($unmappedFile))->assertForbidden();

        // Traversal or non-existent private file returns 404 cleanly.
        $this->get("/documents/companies/{$companyA->id}/%2e%2e/{$companyB->id}/invoices/2/inv.pdf")->assertNotFound();
        $this->get("/documents/companies/{$companyA->id}/invoices/999/missing.pdf")->assertNotFound();

        // Technician in Company A can access service report photos, but NOT invoices.
        $this->actingAs($tech);
        $this->get((string) $storage->privateDocumentUrl($companyAReportPhoto))->assertOk();
        $this->get((string) $storage->privateDocumentUrl($companyAInvoice))->assertForbidden();
    }
}
