<?php

namespace Tests\Feature;

use App\Services\TenantStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class CompanyModuleFileOrganizationTest extends TestCase
{
    public function test_company_and_module_directories_follow_canonical_hierarchy(): void
    {
        $storage = app(TenantStorageService::class);

        $this->assertSame('companies/12', $storage->companyRootDirectory(12));
        $this->assertSame('companies/12/assets', $storage->companyModuleDirectory(12, 'assets'));
        $this->assertSame('companies/12/service-reports/45', $storage->companyModuleDirectory(12, 'Service Reports', 45));
        $this->assertSame('companies/12/company/branding/light', $storage->companyModuleDirectory(12, 'company', 'branding/light'));

        $this->assertTrue($storage->belongsToCompanyDirectory(12, 'companies/12/assets/45/photo.png'));
        $this->assertTrue($storage->belongsToCompanyDirectory(12, 'companies/12/service-reports/45/img.jpg', 'service-reports'));

        // Sibling company prefixes (12 vs 120) or sibling modules must never cross-match.
        $this->assertFalse($storage->belongsToCompanyDirectory(12, 'companies/120/assets/photo.png'));
        $this->assertFalse($storage->belongsToCompanyDirectory(12, 'companies/99/assets/photo.png'));
        $this->assertFalse($storage->belongsToCompanyDirectory(12, 'companies/12/invoices/bill.pdf', 'assets'));
        $this->assertFalse($storage->belongsToCompanyDirectory(12, 'companies/12/../99/assets/photo.png'));
    }

    public function test_company_scoped_uploads_replacements_and_deletions_enforce_tenant_boundaries(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $storage = app(TenantStorageService::class);

        // Store Company 12 public logo & Company 12 private vendor bill + asset photo.
        $logoA = $storage->storeCompanyImage(
            file: UploadedFile::fake()->image('logo.png', 200, 200),
            companyId: 12,
            module: 'company',
            scope: 'branding',
            isPublic: true,
        );

        $billA = $storage->storeCompanyDocument(
            file: UploadedFile::fake()->create('vendor-bill.pdf', 80, 'application/pdf'),
            companyId: 12,
            module: 'vendor-invoices',
            scope: 19,
        );

        $billB = $storage->storeCompanyDocument(
            file: UploadedFile::fake()->create('other-bill.pdf', 80, 'application/pdf'),
            companyId: 99,
            module: 'vendor-invoices',
            scope: 19,
        );

        $this->assertStringStartsWith('companies/12/company/branding/', $logoA);
        $this->assertStringStartsWith('companies/12/vendor-invoices/19/', $billA);
        $this->assertStringStartsWith('companies/99/vendor-invoices/19/', $billB);

        $storage->publicDisk()->assertExists($logoA);
        $storage->privateDisk()->assertExists($billA);
        $storage->privateDisk()->assertExists($billB);

        // Replacing Company 12 logo cleans up the previous Company 12 file cleanly.
        $logoA2 = $storage->replaceCompanyImage(
            newFile: UploadedFile::fake()->image('logo-v2.webp', 300, 300),
            companyId: 12,
            module: 'company',
            existingPath: $logoA,
            scope: 'branding',
            isPublic: true,
        );

        $storage->publicDisk()->assertMissing($logoA);
        $storage->publicDisk()->assertExists($logoA2);

        // Cross-company delete attempt throws InvalidArgumentException and preserves Company 99 file.
        try {
            $storage->deleteCompanyFile(12, $billB);
            $this->fail('Expected cross-company delete to throw InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $storage->privateDisk()->assertExists($billB);
        }

        // Cross-company replace attempt throws InvalidArgumentException without touching Company 99 file.
        try {
            $storage->replaceCompanyDocument(
                newFile: UploadedFile::fake()->create('hijack.pdf', 50, 'application/pdf'),
                companyId: 12,
                module: 'vendor-invoices',
                existingPath: $billB,
                scope: 19,
            );
            $this->fail('Expected cross-company replacement to throw InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $storage->privateDisk()->assertExists($billB);
        }

        // Deleting Company 12's module folder removes only Company 12's folder and preserves Company 99's.
        $deleted = $storage->deleteCompanyModuleDirectory(12, 'vendor-invoices', 19);

        $this->assertTrue($deleted);
        $storage->privateDisk()->assertMissing($billA);
        $storage->privateDisk()->assertExists($billB);
    }

    public function test_company_directory_helpers_reject_invalid_company_ids_modules_and_scopes(): void
    {
        $storage = app(TenantStorageService::class);

        $this->expectException(InvalidArgumentException::class);
        $storage->companyModuleDirectory(0, 'assets');
    }
}
