<?php

namespace Tests\Feature;

use App\Services\TenantStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class FileReplacementAndDeletionTest extends TestCase
{
    public function test_replace_image_and_replace_document_delete_old_file_on_same_disk_only_after_valid_replacement(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $storage = app(TenantStorageService::class);

        // Public image replacement deletes old public file and leaves unrelated private files untouched.
        $oldLogo = $storage->storeImage(UploadedFile::fake()->image('old-logo.png', 200, 200), 'logos', isPublic: true);
        $unrelatedPrivateFile = $storage->storeImage(UploadedFile::fake()->image('private-ref.png', 200, 200), 'logos', isPublic: false);

        // Failed replacement must NOT delete the existing valid logo.
        try {
            $storage->replaceImage(
                newFile: UploadedFile::fake()->create('bad-logo.pdf', 50, 'application/pdf'),
                directory: 'logos',
                existingPath: $oldLogo,
                isPublic: true,
            );
            $this->fail('Expected invalid replacement image to throw ValidationException.');
        } catch (ValidationException) {
            $storage->publicDisk()->assertExists($oldLogo);
        }

        $newLogo = $storage->replaceImage(
            newFile: UploadedFile::fake()->image('new-logo.webp', 300, 300),
            directory: 'logos',
            existingPath: $oldLogo,
            isPublic: true,
        );

        $this->assertNotSame($oldLogo, $newLogo);
        $storage->publicDisk()->assertMissing($oldLogo);
        $storage->publicDisk()->assertExists($newLogo);
        $storage->privateDisk()->assertExists($unrelatedPrivateFile);

        // Private document replacement deletes old PDF only after storing valid new PDF.
        $oldDoc = $storage->storeDocument(UploadedFile::fake()->create('v1.pdf', 100, 'application/pdf'), 'invoices');

        try {
            $storage->replaceDocument(
                newFile: UploadedFile::fake()->create('script.php', 10, 'application/x-httpd-php'),
                directory: 'invoices',
                existingPath: $oldDoc,
            );
            $this->fail('Expected invalid replacement document to throw ValidationException.');
        } catch (ValidationException) {
            $storage->privateDisk()->assertExists($oldDoc);
        }

        $newDoc = $storage->replaceDocument(
            newFile: UploadedFile::fake()->create('v2.pdf', 120, 'application/pdf'),
            directory: 'invoices',
            existingPath: $oldDoc,
        );

        $this->assertNotSame($oldDoc, $newDoc);
        $storage->privateDisk()->assertMissing($oldDoc);
        $storage->privateDisk()->assertExists($newDoc);
    }

    public function test_delete_file_and_delete_files_handle_missing_empty_and_traversal_paths_safely(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $storage = app(TenantStorageService::class);

        $first = $storage->storeImage(UploadedFile::fake()->image('a.png'), 'reports');
        $second = $storage->storeDocument(UploadedFile::fake()->create('b.pdf', 50, 'application/pdf'), 'reports');

        $this->assertFalse($storage->deleteFile(null));
        $this->assertFalse($storage->deleteFile('   '));
        $this->assertFalse($storage->deleteFile('reports/non-existent.png'));

        // Deleting from public disk never removes a private file at the same relative path.
        $this->assertFalse($storage->deleteFile($first, isPublic: true));
        $storage->privateDisk()->assertExists($first);

        $deletedCount = $storage->deleteFiles([$first, $second, 'reports/missing.pdf', null]);

        $this->assertSame(2, $deletedCount);
        $storage->privateDisk()->assertMissing($first);
        $storage->privateDisk()->assertMissing($second);

        $this->expectException(InvalidArgumentException::class);
        $storage->deleteFile('../secret/.env');
    }

    public function test_delete_file_after_commit_preserves_old_file_on_rollback_and_deletes_on_commit(): void
    {
        Storage::fake('private');

        $storage = app(TenantStorageService::class);
        $existingDoc = $storage->storeDocument(UploadedFile::fake()->create('bill.pdf', 80, 'application/pdf'), 'bills');

        // Transaction rollback leaves the old file intact.
        try {
            DB::transaction(function () use ($storage, $existingDoc): void {
                $storage->deleteFileAfterCommit($existingDoc);
                throw new RuntimeException('Simulated persistence failure.');
            });
        } catch (RuntimeException) {
            // Expected rollback.
        }

        $storage->privateDisk()->assertExists($existingDoc);

        // Transaction commit triggers deletion cleanly.
        DB::transaction(function () use ($storage, $existingDoc): void {
            $storage->deleteFileAfterCommit($existingDoc);
        });

        $storage->privateDisk()->assertMissing($existingDoc);
    }
}
