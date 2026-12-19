<?php

namespace App\Http\Middleware;

use App\Exceptions\UnauthorizedCompanyAccessException;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyContextService;
use App\Services\TenantLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyContext
{
    public function __construct(
        protected readonly CompanyContextService $companyContext,
        protected readonly TenantLogService $logService = new TenantLogService,
    ) {}

    /**
     * Resolve and enforce an active company context for the authenticated user.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            $this->logService->shareTenantContext(null, $request);

            if ($request->expectsJson()) {
                abort(401, 'Unauthenticated.');
            }

            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            $this->companyContext->clear(forgetSession: true);
            $this->logService->shareTenantContext(null, $request);

            $this->denyUnauthorizedAccess($request, $user, 'inactive_user', 'Your account is not active.');
        }

        $routeCompany = $request->route('company');

        if ($routeCompany !== null) {
            $targetCompanyId = $routeCompany instanceof Company
                ? $routeCompany->id
                : (is_numeric($routeCompany) ? (int) $routeCompany : 0);

            $membership = $this->companyContext->resolveForVerifiedCompany($user, $targetCompanyId);

            if ($membership === null) {
                $this->logService->shareTenantContext(null, $request);

                $this->denyUnauthorizedAccess(
                    $request,
                    $user,
                    'route_company_denied',
                    'You do not have access to the requested company.',
                    ['requested_company_id' => $routeCompany instanceof Company ? $routeCompany->id : $routeCompany],
                );
            }

            $this->logService->shareTenantContext($membership, $request);

            return $next($request);
        }

        $membership = $this->companyContext->resolveFresh($user);

        if ($membership === null) {
            $this->logService->shareTenantContext(null, $request);

            if ($request->routeIs('company.onboarding')) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                $this->denyUnauthorizedAccess($request, $user, 'no_active_company', 'An active company is required.');
            }

            return redirect()->route('company.onboarding');
        }

        $this->logService->shareTenantContext($membership, $request);

        if ($request->exists('company_id')) {
            $submittedCompanyId = $request->input('company_id');

            if (! is_numeric($submittedCompanyId) || (int) $submittedCompanyId !== $membership->company_id) {
                $this->denyUnauthorizedAccess(
                    $request,
                    $user,
                    'submitted_company_id_mismatch',
                    'You do not have access to the requested company.',
                    [
                        'active_company_id' => $membership->company_id,
                        'submitted_company_id' => $submittedCompanyId,
                    ],
                );
            }
        }

        return $next($request);
    }

    /**
     * Log a structured warning and throw a standardized 403 unauthorized company access exception.
     *
     * @param  array<string, mixed>  $context
     */
    protected function denyUnauthorizedAccess(
        Request $request,
        User $user,
        string $reason,
        string $message,
        array $context = [],
    ): never {
        $this->logService->securityWarning("Unauthorized company access blocked: {$reason}", array_merge([
            'user_id' => $user->id,
            'path' => $request->path(),
            'method' => $request->method(),
            'ip' => $request->ip(),
        ], $context));

        throw new UnauthorizedCompanyAccessException($message);
    }
}
