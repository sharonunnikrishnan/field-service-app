<?php

namespace App\Services;

use App\Models\Company;
use App\Repositories\CompanyRepository;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    public function __construct(
        protected readonly CompanyRepository $companyRepository,
        protected readonly CompanyContextService $companyContextService,
        protected readonly TenantLogService $logService,
    ) {}

    public function findOrFail(int $companyId): Company
    {
        return $this->companyRepository->findOrFail($companyId);
    }

    /**
     * Update a company's profile details atomically and refresh the active company context.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(int $companyId, array $data): Company
    {
        /** @var Company $updated */
        $updated = DB::transaction(function () use ($companyId, $data): Company {
            $company = $this->companyRepository->findOrFail($companyId);

            $email = isset($data['email']) && trim((string) $data['email']) !== ''
                ? strtolower(trim((string) $data['email']))
                : null;

            $payload = [
                'name' => trim((string) $data['name']),
                'email' => $email,
                'phone' => $this->nullableTrimmed($data['phone'] ?? null),
                'address' => $this->nullableTrimmed($data['address'] ?? null),
                'city' => $this->nullableTrimmed($data['city'] ?? null),
                'state' => $this->nullableTrimmed($data['state'] ?? null),
                'country' => ! empty($data['country']) ? trim((string) $data['country']) : 'India',
            ];

            $updatedCompany = $this->companyRepository->update($company, $payload);

            if ($this->companyContextService->companyId() === $updatedCompany->id) {
                $this->companyContextService->clear();
            }

            return $updatedCompany;
        }, attempts: 3);

        DB::afterCommit(function () use ($updated): void {
            $this->logService->tenantAudit('Company workspace profile updated.', [
                'company_id' => $updated->id,
                'company_name' => $updated->name,
            ]);
        });

        return $updated;
    }

    protected function nullableTrimmed(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
