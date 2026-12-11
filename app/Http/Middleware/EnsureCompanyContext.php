<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanyContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyContext
{
    public function __construct(
        protected readonly CompanyContextService $companyContext,
    ) {
    }

    /**
     * Resolve and enforce an active company context for the authenticated user.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user instanceof User) {
            if ($request->expectsJson()) {
                abort(401, 'Unauthenticated.');
            }

            return redirect()->route('login');
        }

        if (!$user->isActive()) {
            $this->companyContext->clear(forgetSession: true);

            abort(403, 'Your account is not active.');
        }

        $routeCompany = $request->route('company');

        if ($routeCompany !== null) {
            $targetCompanyId = $routeCompany instanceof Company
                ? $routeCompany->id
                : (is_numeric($routeCompany) ? (int) $routeCompany : 0);

            $membership = $this->companyContext->resolveForVerifiedCompany($user, $targetCompanyId);

            if ($membership === null) {
                abort(403, 'You do not have access to the requested company.');
            }

            return $next($request);
        }

        $membership = $this->companyContext->resolveFresh($user);

        if ($membership === null) {
            if ($request->routeIs('company.onboarding')) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                abort(403, 'An active company is required.');
            }

            return redirect()->route('company.onboarding');
        }

        return $next($request);
    }
}
