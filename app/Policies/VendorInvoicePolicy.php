<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\User;
use App\Models\VendorInvoice;
use App\Policies\Concerns\AuthorizesTenantResources;

class VendorInvoicePolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ]);
    }

    public function view(User $user, VendorInvoice $vendorInvoice): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ], $vendorInvoice);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::PurchaseOrdersManage);
    }

    public function update(User $user, VendorInvoice $vendorInvoice): bool
    {
        if ($this->recordHasStatus($vendorInvoice, ['paid', 'cancelled'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::PurchaseOrdersManage, $vendorInvoice);
    }

    public function delete(User $user, VendorInvoice $vendorInvoice): bool
    {
        if ($this->recordHasStatus($vendorInvoice, ['paid', 'partially_paid', 'cancelled'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::PurchaseOrdersManage, $vendorInvoice);
    }
}
