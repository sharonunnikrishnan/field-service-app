<?php

namespace App\Services;

use App\Enums\SystemPermission;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\File as FileRule;
use Illuminate\Validation\Rules\ImageFile;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class TenantStorageService
{
    public function publicDiskName(): string
    {
        return (string) config('filesystems.public_disk', 'public');
    }

    public function privateDiskName(): string
    {
        return (string) config('filesystems.private_disk', 'private');
    }

    /**
     * Resolve the target filesystem disk name, defaulting to private storage.
     */
    public function diskName(bool $isPublic = false): string
    {
        return $isPublic ? $this->publicDiskName() : $this->privateDiskName();
    }

    public function publicDisk(): Filesystem
    {
        return Storage::disk($this->publicDiskName());
    }

    public function privateDisk(): Filesystem
    {
        return Storage::disk($this->privateDiskName());
    }

    public function disk(bool $isPublic = false): Filesystem
    {
        return $isPublic ? $this->publicDisk() : $this->privateDisk();
    }

    public function isPublicDiskConfigured(): bool
    {
        return config("filesystems.disks.{$this->publicDiskName()}.visibility") === 'public';
    }

    public function publicUrl(?string $path): ?string
    {
        $trimmedPath = trim((string) $path);

        if ($trimmedPath === '') {
            return null;
        }

        $disk = $this->publicDisk();

        if ($disk instanceof FilesystemAdapter) {
            return $disk->url($trimmedPath);
        }

        return null;
    }

    /**
     * Validate a single uploaded raster image at the Service boundary (SVG disabled).
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function validateImage(
        UploadedFile $file,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
    ): void {
        Validator::make(
            ['image' => $file],
            ['image' => ['required', $this->buildImageRule($maxKilobytes, $allowedTypes, $dimensions)]],
        )->validate();
    }

    /**
     * Validate and store a single image using a safe hashed filename on public or private storage.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function storeImage(
        UploadedFile $file,
        string $directory,
        bool $isPublic = false,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
    ): string {
        $normalizedDirectory = $this->normalizeDirectory($directory);
        $this->validateImage($file, $maxKilobytes, $allowedTypes, $dimensions);

        return $this->persistUploadedFile($file, $normalizedDirectory, $isPublic);
    }

    /**
     * Validate all uploaded images up front before writing any file, then store all images safely.
     *
     * @param  list<UploadedFile>  $files
     * @param  list<string>  $allowedTypes
     * @return list<string>
     *
     * @throws ValidationException
     */
    public function storeImages(
        array $files,
        string $directory,
        bool $isPublic = false,
        int $maxFiles = 5,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
    ): array {
        $normalizedDirectory = $this->normalizeDirectory($directory);
        $imageRule = $this->buildImageRule($maxKilobytes, $allowedTypes, $dimensions);

        Validator::make(
            ['images' => $files],
            [
                'images' => ['required', 'array', "max:{$maxFiles}"],
                'images.*' => ['required', $imageRule],
            ],
        )->validate();

        $storedPaths = [];

        foreach ($files as $file) {
            $storedPaths[] = $this->persistUploadedFile($file, $normalizedDirectory, $isPublic);
        }

        return $storedPaths;
    }

    /**
     * Validate a single business document or receipt upload at the Service boundary.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function validateDocument(
        UploadedFile $file,
        int $maxKilobytes = 10240,
        array $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ): void {
        Validator::make(
            ['document' => $file],
            ['document' => ['required', $this->buildDocumentRule($maxKilobytes, $allowedTypes)]],
        )->validate();
    }

    /**
     * Validate and store a single business document using a safe hashed filename.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function storeDocument(
        UploadedFile $file,
        string $directory,
        bool $isPublic = false,
        int $maxKilobytes = 10240,
        array $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ): string {
        $normalizedDirectory = $this->normalizeDirectory($directory);
        $this->validateDocument($file, $maxKilobytes, $allowedTypes);

        return $this->persistUploadedFile($file, $normalizedDirectory, $isPublic);
    }

    /**
     * Safely replace an existing image: validates & stores the new upload BEFORE deleting the old file.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function replaceImage(
        UploadedFile $newFile,
        string $directory,
        ?string $existingPath = null,
        bool $isPublic = false,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
        bool $deferOldDeletion = false,
    ): string {
        $newPath = $this->storeImage(
            file: $newFile,
            directory: $directory,
            isPublic: $isPublic,
            maxKilobytes: $maxKilobytes,
            allowedTypes: $allowedTypes,
            dimensions: $dimensions,
        );

        $this->removeReplacedFile($existingPath, $newPath, $isPublic, $deferOldDeletion);

        return $newPath;
    }

    /**
     * Safely replace an existing document: validates & stores the new upload BEFORE deleting the old file.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function replaceDocument(
        UploadedFile $newFile,
        string $directory,
        ?string $existingPath = null,
        bool $isPublic = false,
        int $maxKilobytes = 10240,
        array $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
        bool $deferOldDeletion = false,
    ): string {
        $newPath = $this->storeDocument(
            file: $newFile,
            directory: $directory,
            isPublic: $isPublic,
            maxKilobytes: $maxKilobytes,
            allowedTypes: $allowedTypes,
        );

        $this->removeReplacedFile($existingPath, $newPath, $isPublic, $deferOldDeletion);

        return $newPath;
    }

    /**
     * Safely delete a stored file from the explicit public or private disk when it exists.
     */
    public function deleteFile(?string $path, bool $isPublic = false): bool
    {
        $normalizedPath = $this->normalizeFilePath($path);

        if ($normalizedPath === null) {
            return false;
        }

        $disk = $this->disk($isPublic);

        if (! $disk->exists($normalizedPath)) {
            return false;
        }

        return $disk->delete($normalizedPath);
    }

    /**
     * Safely delete multiple stored files from the explicit public or private disk.
     *
     * @param  list<string|null>  $paths
     */
    public function deleteFiles(array $paths, bool $isPublic = false): int
    {
        $deletedCount = 0;

        foreach ($paths as $path) {
            if ($this->deleteFile($path, $isPublic)) {
                $deletedCount++;
            }
        }

        return $deletedCount;
    }

    /**
     * Defer old file deletion until the current DB transaction commits (or delete immediately outside transactions).
     */
    public function deleteFileAfterCommit(?string $path, bool $isPublic = false): void
    {
        $normalizedPath = $this->normalizeFilePath($path);

        if ($normalizedPath === null) {
            return;
        }

        DB::afterCommit(function () use ($normalizedPath, $isPublic): void {
            $this->deleteFile($normalizedPath, $isPublic);
        });
    }

    /**
     * Build the canonical root storage prefix for a tenant company.
     */
    public function companyRootDirectory(int $companyId): string
    {
        if ($companyId <= 0) {
            throw new InvalidArgumentException('A valid positive company ID is required for tenant storage.');
        }

        return "companies/{$companyId}";
    }

    /**
     * Build the canonical directory path organized by company and module (e.g. companies/12/service-reports/45).
     */
    public function companyModuleDirectory(int $companyId, string $module, int|string|null $scope = null): string
    {
        $base = $this->companyRootDirectory($companyId).'/'.$this->normalizeModuleName($module);
        $normalizedScope = $this->normalizeScopeSegments($scope);

        if ($normalizedScope === null) {
            return $base;
        }

        return "{$base}/{$normalizedScope}";
    }

    /**
     * Determine whether a stored path lives strictly inside the given company's (and optional module's) directory tree.
     */
    public function belongsToCompanyDirectory(int $companyId, ?string $path, ?string $module = null): bool
    {
        if ($companyId <= 0) {
            return false;
        }

        try {
            $normalizedPath = $this->normalizeFilePath($path);
        } catch (InvalidArgumentException) {
            return false;
        }

        if ($normalizedPath === null) {
            return false;
        }

        $prefix = $module !== null
            ? $this->companyModuleDirectory($companyId, $module).'/'
            : $this->companyRootDirectory($companyId).'/';

        return str_starts_with($normalizedPath, $prefix);
    }

    /**
     * Assert that a file path belongs to the given company (and optional module) or throw InvalidArgumentException.
     */
    public function assertCompanyOwnedPath(int $companyId, string $path, ?string $module = null): string
    {
        if (! $this->belongsToCompanyDirectory($companyId, $path, $module)) {
            throw new InvalidArgumentException('The storage path does not belong to the specified company directory.');
        }

        return (string) $this->normalizeFilePath($path);
    }

    /**
     * Validate and store an image under companies/{companyId}/{module}/{scope?}.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function storeCompanyImage(
        UploadedFile $file,
        int $companyId,
        string $module,
        int|string|null $scope = null,
        bool $isPublic = false,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
    ): string {
        return $this->storeImage(
            file: $file,
            directory: $this->companyModuleDirectory($companyId, $module, $scope),
            isPublic: $isPublic,
            maxKilobytes: $maxKilobytes,
            allowedTypes: $allowedTypes,
            dimensions: $dimensions,
        );
    }

    /**
     * Validate and store a batch of images under companies/{companyId}/{module}/{scope?}.
     *
     * @param  list<UploadedFile>  $files
     * @param  list<string>  $allowedTypes
     * @return list<string>
     *
     * @throws ValidationException
     */
    public function storeCompanyImages(
        array $files,
        int $companyId,
        string $module,
        int|string|null $scope = null,
        bool $isPublic = false,
        int $maxFiles = 5,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
    ): array {
        return $this->storeImages(
            files: $files,
            directory: $this->companyModuleDirectory($companyId, $module, $scope),
            isPublic: $isPublic,
            maxFiles: $maxFiles,
            maxKilobytes: $maxKilobytes,
            allowedTypes: $allowedTypes,
            dimensions: $dimensions,
        );
    }

    /**
     * Validate and store a document under companies/{companyId}/{module}/{scope?}.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function storeCompanyDocument(
        UploadedFile $file,
        int $companyId,
        string $module,
        int|string|null $scope = null,
        bool $isPublic = false,
        int $maxKilobytes = 10240,
        array $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ): string {
        return $this->storeDocument(
            file: $file,
            directory: $this->companyModuleDirectory($companyId, $module, $scope),
            isPublic: $isPublic,
            maxKilobytes: $maxKilobytes,
            allowedTypes: $allowedTypes,
        );
    }

    /**
     * Replace a company-owned image while refusing to delete any previous path outside the company boundary.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function replaceCompanyImage(
        UploadedFile $newFile,
        int $companyId,
        string $module,
        ?string $existingPath = null,
        int|string|null $scope = null,
        bool $isPublic = false,
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
        bool $deferOldDeletion = false,
    ): string {
        $verifiedExisting = $this->verifyOptionalCompanyPath($companyId, $existingPath);

        return $this->replaceImage(
            newFile: $newFile,
            directory: $this->companyModuleDirectory($companyId, $module, $scope),
            existingPath: $verifiedExisting,
            isPublic: $isPublic,
            maxKilobytes: $maxKilobytes,
            allowedTypes: $allowedTypes,
            dimensions: $dimensions,
            deferOldDeletion: $deferOldDeletion,
        );
    }

    /**
     * Replace a company-owned document while refusing to delete any previous path outside the company boundary.
     *
     * @param  list<string>  $allowedTypes
     *
     * @throws ValidationException
     */
    public function replaceCompanyDocument(
        UploadedFile $newFile,
        int $companyId,
        string $module,
        ?string $existingPath = null,
        int|string|null $scope = null,
        bool $isPublic = false,
        int $maxKilobytes = 10240,
        array $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
        bool $deferOldDeletion = false,
    ): string {
        $verifiedExisting = $this->verifyOptionalCompanyPath($companyId, $existingPath);

        return $this->replaceDocument(
            newFile: $newFile,
            directory: $this->companyModuleDirectory($companyId, $module, $scope),
            existingPath: $verifiedExisting,
            isPublic: $isPublic,
            maxKilobytes: $maxKilobytes,
            allowedTypes: $allowedTypes,
            deferOldDeletion: $deferOldDeletion,
        );
    }

    /**
     * Delete a file only after verifying it belongs strictly to the specified company (and optional module).
     */
    public function deleteCompanyFile(int $companyId, ?string $path, ?string $module = null, bool $isPublic = false): bool
    {
        $normalized = $this->normalizeFilePath($path);

        if ($normalized === null) {
            return false;
        }

        $verifiedPath = $this->assertCompanyOwnedPath($companyId, $normalized, $module);

        return $this->deleteFile($verifiedPath, $isPublic);
    }

    /**
     * Delete an entire module or record subdirectory inside companies/{companyId}/ cleanly.
     */
    public function deleteCompanyModuleDirectory(
        int $companyId,
        string $module,
        int|string|null $scope = null,
        bool $isPublic = false,
    ): bool {
        $directory = $this->companyModuleDirectory($companyId, $module, $scope);
        $disk = $this->disk($isPublic);

        if (! $disk->exists($directory)) {
            return false;
        }

        return $disk->deleteDirectory($directory);
    }

    /**
     * Parse a canonical private storage path into company ID, module slug, and normalized path.
     *
     * @return null|array{company_id: int, module: string, path: string}
     */
    public function parseCompanyModulePath(?string $path): ?array
    {
        $normalized = $this->normalizeFilePath($path);

        if ($normalized === null) {
            return null;
        }

        $segments = explode('/', $normalized);

        if (count($segments) < 4 || $segments[0] !== 'companies') {
            return null;
        }

        if (! preg_match('/^[1-9][0-9]*$/', $segments[1])) {
            return null;
        }

        if (! preg_match('/^[a-z0-9-]+$/', $segments[2])) {
            return null;
        }

        return [
            'company_id' => (int) $segments[1],
            'module' => $segments[2],
            'path' => $normalized,
        ];
    }

    /**
     * Map a private storage module slug to the active-company permissions allowed to read its documents.
     * Unmapped modules fail closed (null) so unapproved directories cannot be accessed.
     *
     * @return null|list<SystemPermission>
     */
    public function permissionsForPrivateModule(string $module): ?array
    {
        return match ($module) {
            'company' => [SystemPermission::CompanySettings],
            'customers', 'service-locations' => [SystemPermission::CustomersView, SystemPermission::CustomersManage],
            'services' => [SystemPermission::ServicesView, SystemPermission::ServicesManage],
            'assets' => [SystemPermission::AssetsView, SystemPermission::AssetsManage],
            'inventory' => [SystemPermission::InventoryView, SystemPermission::InventoryManage],
            'quotations' => [SystemPermission::QuotationsView, SystemPermission::QuotationsManage],
            'work-orders' => [
                SystemPermission::WorkOrdersView,
                SystemPermission::WorkOrdersCreate,
                SystemPermission::WorkOrdersEdit,
                SystemPermission::WorkOrdersDelete,
                SystemPermission::WorkOrdersAssign,
            ],
            'service-reports' => [SystemPermission::ServiceReportsView, SystemPermission::ServiceReportsCreate],
            'invoices' => [SystemPermission::InvoicesView, SystemPermission::InvoicesManage],
            'customer-payments', 'payments' => [SystemPermission::PaymentsView, SystemPermission::PaymentsRecord],
            'vendors' => [SystemPermission::VendorsView, SystemPermission::VendorsManage],
            'purchase-orders', 'purchase-receivings' => [SystemPermission::PurchaseOrdersView, SystemPermission::PurchaseOrdersManage],
            'vendor-invoices' => [
                SystemPermission::ExpensesView,
                SystemPermission::ExpensesManage,
                SystemPermission::PurchaseOrdersView,
                SystemPermission::PurchaseOrdersManage,
            ],
            'expenses' => [SystemPermission::ExpensesView, SystemPermission::ExpensesManage],
            default => null,
        };
    }

    /**
     * Build the authenticated, tenant-checked HTTP delivery URL for a stored private file.
     */
    public function privateDocumentUrl(?string $path, bool $download = false): ?string
    {
        $normalized = $this->normalizeFilePath($path);

        if ($normalized === null) {
            return null;
        }

        return route('tenant.documents.show', array_filter([
            'path' => $normalized,
            'download' => $download ? 1 : null,
        ], static fn (mixed $value): bool => $value !== null));
    }

    /**
     * @param  list<string>  $allowedTypes
     */
    protected function buildImageRule(
        int $maxKilobytes = 5120,
        array $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'],
        ?Dimensions $dimensions = null,
    ): ImageFile {
        $rule = FileRule::image()
            ->types($allowedTypes)
            ->extensions($allowedTypes)
            ->max($maxKilobytes);

        if ($dimensions !== null) {
            $rule->dimensions($dimensions);
        }

        return $rule;
    }

    /**
     * @param  list<string>  $allowedTypes
     */
    protected function buildDocumentRule(
        int $maxKilobytes = 10240,
        array $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ): FileRule {
        return FileRule::types($allowedTypes)
            ->extensions($allowedTypes)
            ->max($maxKilobytes);
    }

    protected function removeReplacedFile(
        ?string $existingPath,
        string $newPath,
        bool $isPublic,
        bool $deferOldDeletion,
    ): void {
        $normalizedExistingPath = $this->normalizeFilePath($existingPath);

        if ($normalizedExistingPath === null || $normalizedExistingPath === $newPath) {
            return;
        }

        if ($deferOldDeletion) {
            $this->deleteFileAfterCommit($normalizedExistingPath, $isPublic);

            return;
        }

        $this->deleteFile($normalizedExistingPath, $isPublic);
    }

    protected function persistUploadedFile(UploadedFile $file, string $normalizedDirectory, bool $isPublic): string
    {
        $storedPath = $file->store($normalizedDirectory, [
            'disk' => $this->diskName($isPublic),
        ]);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Failed to store uploaded file.');
        }

        return $storedPath;
    }

    protected function normalizeDirectory(string $directory): string
    {
        $normalized = trim(str_replace('\\', '/', $directory), '/');

        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            throw new InvalidArgumentException('The storage directory path is invalid.');
        }

        return $normalized;
    }

    protected function normalizeFilePath(?string $path): ?string
    {
        $normalized = trim(str_replace('\\', '/', (string) $path), '/');

        if ($normalized === '') {
            return null;
        }

        if (str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            throw new InvalidArgumentException('The storage file path is invalid.');
        }

        return $normalized;
    }

    protected function normalizeModuleName(string $module): string
    {
        $trimmed = trim(str_replace('\\', '/', $module), '/');

        if ($trimmed === '' || str_contains($trimmed, '..') || str_contains($trimmed, '/') || str_contains($trimmed, "\0")) {
            throw new InvalidArgumentException('The storage module name is invalid.');
        }

        $slug = Str::slug($trimmed, '-');

        if ($slug === '') {
            throw new InvalidArgumentException('The storage module name is invalid.');
        }

        return $slug;
    }

    protected function normalizeScopeSegments(int|string|null $scope): ?string
    {
        if ($scope === null) {
            return null;
        }

        if (is_int($scope)) {
            if ($scope <= 0) {
                throw new InvalidArgumentException('The storage record scope ID must be positive.');
            }

            return (string) $scope;
        }

        $trimmed = trim(str_replace('\\', '/', $scope), '/');

        if ($trimmed === '') {
            return null;
        }

        $segments = explode('/', $trimmed);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || ! preg_match('/^[A-Za-z0-9_-]+$/', $segment)) {
                throw new InvalidArgumentException('The storage scope path is invalid.');
            }
        }

        return implode('/', $segments);
    }

    protected function verifyOptionalCompanyPath(int $companyId, ?string $path): ?string
    {
        $normalized = $this->normalizeFilePath($path);

        if ($normalized === null) {
            return null;
        }

        return $this->assertCompanyOwnedPath($companyId, $normalized);
    }
}
