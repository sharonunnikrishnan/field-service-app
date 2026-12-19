<?php

namespace App\Http\Controllers;

use App\Exceptions\UnauthorizedCompanyAccessException;
use App\Services\CompanyContextService;
use App\Services\TenantLogService;
use App\Services\TenantStorageService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateDocumentController extends Controller
{
    public function __invoke(
        Request $request,
        string $path,
        CompanyContextService $companyContext,
        TenantStorageService $storageService,
        TenantLogService $logService,
    ): StreamedResponse {
        try {
            $parsed = $storageService->parseCompanyModulePath($path);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        if ($parsed === null) {
            abort(404);
        }

        $activeCompanyId = $companyContext->requireCompanyId();

        if ($parsed['company_id'] !== $activeCompanyId) {
            $logService->securityWarning('Unauthorized cross-company private document access attempt.', [
                'user_id' => $request->user()?->id,
                'active_company_id' => $activeCompanyId,
                'requested_company_id' => $parsed['company_id'],
                'module' => $parsed['module'],
                'path' => $parsed['path'],
                'ip' => $request->ip(),
            ]);

            throw new UnauthorizedCompanyAccessException('You do not have access to documents belonging to another company.');
        }

        $requiredPermissions = $storageService->permissionsForPrivateModule($parsed['module']);

        if ($requiredPermissions === null || ! $companyContext->hasAnyPermission($requiredPermissions)) {
            abort(403, 'You do not have permission to access documents in this module.');
        }

        $disk = $storageService->privateDisk();

        if (! $disk instanceof FilesystemAdapter || ! $disk->exists($parsed['path'])) {
            abort(404);
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return $disk->response(
            $parsed['path'],
            basename($parsed['path']),
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
            ],
            $disposition,
        );
    }
}
