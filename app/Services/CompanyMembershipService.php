<?php

namespace App\Services;

use App\Enums\CompanyRole;
use App\Enums\SystemPermission;
use App\Enums\TenantErrorCode;
use App\Events\CompanyMembershipRoleAssigned;
use App\Exceptions\TenantDomainException;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Repositories\CompanyMembershipRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CompanyMembershipService
{
    public function __construct(
        protected readonly CompanyMembershipRepository $membershipRepository,
        protected readonly RoleRepository $roleRepository,
        protected readonly UserRepository $userRepository,
        protected readonly CompanyContextService $companyContextService,
        protected readonly TenantLogService $logService,
    ) {}

    /**
     * Paginate memberships belonging strictly to the active company with filters and allowlisted sorting.
     *
     * @return LengthAwarePaginator<int, CompanyMembership>
     */
    public function paginateForCompany(
        int $companyId,
        ?string $search = null,
        int $perPage = 10,
        ?string $status = null,
        ?int $roleId = null,
        string $sortField = 'id',
        string $sortDirection = 'asc',
    ): LengthAwarePaginator {
        $safePerPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        return $this->membershipRepository
            ->queryForCompany($companyId, $search, $status, $roleId, $sortField, $sortDirection)
            ->paginate($safePerPage);
    }

    /**
     * @return array{all: int, active: int, inactive: int}
     */
    public function getStatusCounts(int $companyId): array
    {
        return $this->membershipRepository->getStatusCountsForCompany($companyId);
    }

    /**
     * Add an existing active user or provision a new team account into the company workspace.
     *
     * @param  array<string, mixed>  $data
     */
    public function addMember(
        int $companyId,
        array $data,
        ?CompanyMembership $actorMembership = null,
    ): CompanyMembership {
        /** @var CompanyMembership $membership */
        $membership = DB::transaction(function () use ($companyId, $data, $actorMembership): CompanyMembership {
            if ($actorMembership !== null) {
                $this->guardActorPermission($companyId, $actorMembership, SystemPermission::UsersCreate);
            }

            $targetRole = $this->roleRepository->findOrFail((int) $data['role_id']);

            if (
                $actorMembership !== null
                && $targetRole->companyRole() === CompanyRole::Owner
                && $actorMembership->role?->companyRole() !== CompanyRole::Owner
            ) {
                throw TenantDomainException::forCompany(
                    $companyId,
                    __('Only a company Owner can add a member with the Owner role.'),
                    TenantErrorCode::UnauthorizedAction,
                );
            }

            $email = strtolower(trim((string) $data['email']));
            $user = $this->userRepository->findByEmail($email);

            if (! $user instanceof User) {
                $password = trim((string) ($data['password'] ?? ''));

                if ($password === '') {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('A temporary password is required when creating a new user account.'),
                        TenantErrorCode::ValidationFailed,
                    );
                }

                $phone = isset($data['phone']) && trim((string) $data['phone']) !== ''
                    ? trim((string) $data['phone'])
                    : null;

                $user = $this->userRepository->create([
                    'name' => trim((string) $data['name']),
                    'email' => $email,
                    'phone' => $phone,
                    'password' => (string) $data['password'],
                    'status' => 'active',
                ]);
            } else {
                if (! $user->isActive()) {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('Inactive user accounts cannot be added to a company workspace.'),
                        TenantErrorCode::DomainRuleViolation,
                    );
                }

                if ($this->membershipRepository->findByCompanyAndUser($companyId, $user->id) !== null) {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('This user is already a member of the company workspace.'),
                        TenantErrorCode::DomainRuleViolation,
                    );
                }
            }

            $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

            return $this->membershipRepository->create([
                'company_id' => $companyId,
                'user_id' => $user->id,
                'role_id' => $targetRole->id,
                'status' => $status,
            ])->load(['user', 'role', 'company']);
        }, attempts: 3);

        DB::afterCommit(function () use ($membership, $actorMembership): void {
            $this->logService->tenantAudit('Company member added.', [
                'company_id' => $membership->company_id,
                'membership_id' => $membership->id,
                'user_id' => $membership->user_id,
                'role' => $membership->role->slug,
                'status' => $membership->status,
                'actor_user_id' => $actorMembership?->user_id,
            ]);
        });

        if ($membership->isActive()) {
            CompanyMembershipRoleAssigned::dispatch(
                $membership->company_id,
                $membership->id,
                $membership->user_id,
                $membership->role->name,
                $membership->company->name,
                $actorMembership?->user_id,
            );
        }

        return $membership;
    }

    /**
     * Assign a role to a company membership with privilege, tenant-boundary, and last-owner guards.
     */
    public function assignRole(
        int $companyId,
        int $membershipId,
        int $roleId,
        ?CompanyMembership $actorMembership = null,
    ): CompanyMembership {
        $previousRoleId = null;

        /** @var CompanyMembership $updated */
        $updated = DB::transaction(function () use ($companyId, $membershipId, $roleId, $actorMembership, &$previousRoleId): CompanyMembership {
            $membership = $this->membershipRepository->findOrFailForCompany($companyId, $membershipId);
            $previousRoleId = $membership->role_id;
            $targetRole = $this->roleRepository->findOrFail($roleId);

            if ($actorMembership !== null) {
                $this->guardActorPermission($companyId, $actorMembership, SystemPermission::RolesManage);

                $actorCompanyRole = $actorMembership->role?->companyRole();

                if ($membership->role?->companyRole() === CompanyRole::Owner && $actorCompanyRole !== CompanyRole::Owner) {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('Only a company Owner can change an Owner role assignment.'),
                        TenantErrorCode::UnauthorizedAction,
                    );
                }

                if ($targetRole->companyRole() === CompanyRole::Owner && $actorCompanyRole !== CompanyRole::Owner) {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('Only a company Owner can assign the Owner role.'),
                        TenantErrorCode::UnauthorizedAction,
                    );
                }
            }

            if (
                $membership->isActive()
                && $membership->role?->companyRole() === CompanyRole::Owner
                && $targetRole->companyRole() !== CompanyRole::Owner
                && $this->membershipRepository->countActiveOwnersForCompany($companyId) <= 1
            ) {
                throw TenantDomainException::forCompany(
                    $companyId,
                    __('A company must retain at least one active Owner.'),
                    TenantErrorCode::DomainRuleViolation,
                );
            }

            $updatedMembership = $this->membershipRepository->updateRole($membership, $targetRole->id);

            if ($actorMembership !== null && $actorMembership->id === $updatedMembership->id) {
                $this->companyContextService->clear();
            }

            return $updatedMembership;
        }, attempts: 3);

        if ($previousRoleId !== $updated->role_id) {
            CompanyMembershipRoleAssigned::dispatch(
                $updated->company_id,
                $updated->id,
                $updated->user_id,
                $updated->role->name,
                $updated->company->name,
                $actorMembership?->user_id,
            );
        }

        return $updated;
    }

    /**
     * Activate or deactivate a company membership while protecting Owners and self-access.
     */
    public function updateStatus(
        int $companyId,
        int $membershipId,
        string $status,
        ?CompanyMembership $actorMembership = null,
    ): CompanyMembership {
        $normalizedStatus = $status === 'inactive' ? 'inactive' : 'active';

        /** @var CompanyMembership $updated */
        $updated = DB::transaction(function () use ($companyId, $membershipId, $normalizedStatus, $actorMembership): CompanyMembership {
            $membership = $this->membershipRepository->findOrFailForCompany($companyId, $membershipId);

            if ($actorMembership !== null) {
                $this->guardActorPermission($companyId, $actorMembership, SystemPermission::UsersEdit);

                if ($actorMembership->id === $membership->id && $normalizedStatus !== 'active') {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('You cannot deactivate your own active membership.'),
                        TenantErrorCode::DomainRuleViolation,
                    );
                }

                if (
                    $membership->role?->companyRole() === CompanyRole::Owner
                    && $actorMembership->role?->companyRole() !== CompanyRole::Owner
                ) {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('Only a company Owner can change an Owner membership status.'),
                        TenantErrorCode::UnauthorizedAction,
                    );
                }
            }

            if (
                $membership->isActive()
                && $normalizedStatus !== 'active'
                && $membership->role?->companyRole() === CompanyRole::Owner
                && $this->membershipRepository->countActiveOwnersForCompany($companyId) <= 1
            ) {
                throw TenantDomainException::forCompany(
                    $companyId,
                    __('A company must retain at least one active Owner.'),
                    TenantErrorCode::DomainRuleViolation,
                );
            }

            $updatedMembership = $this->membershipRepository->updateStatus($membership, $normalizedStatus);

            if ($actorMembership !== null && $actorMembership->id === $updatedMembership->id) {
                $this->companyContextService->clear();
            }

            return $updatedMembership;
        }, attempts: 3);

        DB::afterCommit(function () use ($updated, $actorMembership): void {
            $this->logService->tenantAudit('Company membership status updated.', [
                'company_id' => $updated->company_id,
                'membership_id' => $updated->id,
                'user_id' => $updated->user_id,
                'status' => $updated->status,
                'actor_user_id' => $actorMembership?->user_id,
            ]);
        });

        return $updated;
    }

    /**
     * Remove a member from the company workspace while keeping the underlying global user intact.
     */
    public function removeMember(
        int $companyId,
        int $membershipId,
        ?CompanyMembership $actorMembership = null,
    ): void {
        $deletedSnapshot = [];

        DB::transaction(function () use ($companyId, $membershipId, $actorMembership, &$deletedSnapshot): void {
            $membership = $this->membershipRepository->findOrFailForCompany($companyId, $membershipId);

            if ($actorMembership !== null) {
                $this->guardActorPermission($companyId, $actorMembership, SystemPermission::UsersDelete);

                if ($actorMembership->id === $membership->id) {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('You cannot remove your own company membership.'),
                        TenantErrorCode::DomainRuleViolation,
                    );
                }

                if (
                    $membership->role?->companyRole() === CompanyRole::Owner
                    && $actorMembership->role?->companyRole() !== CompanyRole::Owner
                ) {
                    throw TenantDomainException::forCompany(
                        $companyId,
                        __('Only a company Owner can remove an Owner membership.'),
                        TenantErrorCode::UnauthorizedAction,
                    );
                }
            }

            if (
                $membership->isActive()
                && $membership->role?->companyRole() === CompanyRole::Owner
                && $this->membershipRepository->countActiveOwnersForCompany($companyId) <= 1
            ) {
                throw TenantDomainException::forCompany(
                    $companyId,
                    __('A company must retain at least one active Owner.'),
                    TenantErrorCode::DomainRuleViolation,
                );
            }

            $deletedSnapshot = [
                'company_id' => $membership->company_id,
                'membership_id' => $membership->id,
                'user_id' => $membership->user_id,
                'role' => $membership->role?->slug,
                'actor_user_id' => $actorMembership?->user_id,
            ];

            $this->membershipRepository->delete($membership);
        }, attempts: 3);

        DB::afterCommit(function () use ($deletedSnapshot): void {
            if ($deletedSnapshot !== []) {
                $this->logService->tenantAudit('Company member removed.', $deletedSnapshot);
            }
        });
    }

    protected function guardActorPermission(
        int $companyId,
        CompanyMembership $actorMembership,
        SystemPermission $permission,
    ): void {
        if ($actorMembership->company_id !== $companyId || ! $actorMembership->isActive()) {
            throw TenantDomainException::forCompany(
                $companyId,
                __('You do not hold an active membership in this company.'),
                TenantErrorCode::UnauthorizedCompany,
            );
        }

        if (! $actorMembership->role?->hasPermission($permission)) {
            throw TenantDomainException::forCompany(
                $companyId,
                __('You do not have permission to perform this action.'),
                TenantErrorCode::UnauthorizedAction,
            );
        }
    }
}
