<?php

namespace Tests\Feature;

use App\Services\TenantStorageService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicAndPrivateStorageTest extends TestCase
{
    public function test_public_and_private_storage_disks_are_explicitly_configured_and_isolated(): void
    {
        $this->assertSame('public', config('filesystems.public_disk'));
        $this->assertSame('private', config('filesystems.private_disk'));

        $this->assertSame(storage_path('app/private'), config('filesystems.disks.private.root'));
        $this->assertSame('private', config('filesystems.disks.private.visibility'));
        $this->assertFalse((bool) config('filesystems.disks.private.serve'));

        $this->assertSame(storage_path('app/public'), config('filesystems.disks.public.root'));
        $this->assertSame('public', config('filesystems.disks.public.visibility'));

        $storageService = app(TenantStorageService::class);

        // Private storage is always the default when $isPublic is omitted.
        $this->assertSame('private', $storageService->privateDiskName());
        $this->assertSame('private', $storageService->diskName());
        $this->assertSame('public', $storageService->publicDiskName());
        $this->assertSame('public', $storageService->diskName(isPublic: true));
        $this->assertTrue($storageService->isPublicDiskConfigured());

        Storage::fake('public');
        Storage::fake('private');

        $storageService->privateDisk()->put('invoices/secret.pdf', 'confidential-pdf');
        $storageService->publicDisk()->put('logos/acme.png', 'public-logo');

        $storageService->privateDisk()->assertExists('invoices/secret.pdf');
        $storageService->publicDisk()->assertMissing('invoices/secret.pdf');

        $storageService->publicDisk()->assertExists('logos/acme.png');
        $storageService->privateDisk()->assertMissing('logos/acme.png');

        $this->assertNull($storageService->publicUrl(null));
        $this->assertNull($storageService->publicUrl('   '));
        $this->assertStringContainsString('/storage/logos/acme.png', (string) $storageService->publicUrl('logos/acme.png'));
    }

    public function test_tenant_storage_service_respects_configured_public_and_private_disk_overrides(): void
    {
        config([
            'filesystems.public_disk' => 's3',
            'filesystems.private_disk' => 'local',
        ]);

        $storageService = app(TenantStorageService::class);

        $this->assertSame('s3', $storageService->publicDiskName());
        $this->assertSame('local', $storageService->privateDiskName());
        $this->assertSame('local', $storageService->diskName());
        $this->assertSame('s3', $storageService->diskName(isPublic: true));
        $this->assertFalse($storageService->isPublicDiskConfigured());
    }
}
