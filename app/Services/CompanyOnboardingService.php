<?php

namespace App\Services;

use App\Events\CompanyCreated;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Repositories\CompanyMembershipRepository;
use App\Repositories\CompanyRepository;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompanyOnboardingService
{
    public function __construct(
        protected readonly CompanyRepository $companyRepository,
        protected readonly CompanyMembershipRepository $membershipRepository,
        protected readonly CompanyContextService $companyContextService,
    ) {}

    /**
     * Atomically create a new active company, assign the user as its Owner,
     * and activate the new company in the user's session context.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws RuntimeException If the user is not active.
     */
    public function createCompanyForUser(User $user, array $data): CompanyMembership
    {
        if (! $user->isActive()) {
            throw new RuntimeException('Only active users can create a company.');
        }

        /** @var CompanyMembership $membership */
        $membership = DB::transaction(function () use ($user, $data): CompanyMembership {
            $company = $this->companyRepository->create([
                'name' => (string) $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'country' => ! empty($data['country']) ? (string) $data['country'] : 'India',
                'status' => 'active',
            ]);

            $ownerRole = $this->membershipRepository->findOrCreateOwnerRole();

            return $this->membershipRepository->create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role_id' => $ownerRole->id,
                'status' => 'active',
            ]);
        }, attempts: 3);

        $switchedMembership = $this->companyContextService->switchCompany($membership->company_id, $user);

        CompanyCreated::dispatch(
            $switchedMembership->company_id,
            $switchedMembership->company->name,
            $user->id,
        );

        return $switchedMembership;
    }
}
