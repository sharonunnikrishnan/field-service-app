<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\QuotationItem;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class QuotationItemPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::QuotationsView,
            SystemPermission::QuotationsManage,
        ]);
    }

    public function view(User $user, QuotationItem $quotationItem): bool
    {
        return $this->allowsAnyRelatedCompanyRecordPermission($user, [
            SystemPermission::QuotationsView,
            SystemPermission::QuotationsManage,
        ], $quotationItem->quotation);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::QuotationsManage);
    }

    public function update(User $user, QuotationItem $quotationItem): bool
    {
        $quotation = $quotationItem->quotation;

        if ($quotation !== null && $this->recordHasStatus($quotation, ['accepted', 'converted'])) {
            return false;
        }

        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::QuotationsManage,
            $quotation,
        );
    }

    public function delete(User $user, QuotationItem $quotationItem): bool
    {
        $quotation = $quotationItem->quotation;

        if ($quotation !== null && $this->recordHasStatus($quotation, ['accepted', 'converted'])) {
            return false;
        }

        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::QuotationsManage,
            $quotation,
        );
    }
}
