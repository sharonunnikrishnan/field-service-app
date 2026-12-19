<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Quotation;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class QuotationPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::QuotationsView,
            SystemPermission::QuotationsManage,
        ]);
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::QuotationsView,
            SystemPermission::QuotationsManage,
        ], $quotation);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::QuotationsManage);
    }

    public function update(User $user, Quotation $quotation): bool
    {
        if ($this->recordHasStatus($quotation, ['accepted', 'converted'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::QuotationsManage, $quotation);
    }

    public function delete(User $user, Quotation $quotation): bool
    {
        if ($this->recordHasStatus($quotation, ['accepted', 'converted'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::QuotationsManage, $quotation);
    }
}
