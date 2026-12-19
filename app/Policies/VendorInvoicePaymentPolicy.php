<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\User;
use App\Models\VendorInvoicePayment;
use App\Policies\Concerns\AuthorizesTenantResources;

class VendorInvoicePaymentPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ]);
    }

    public function view(User $user, VendorInvoicePayment $vendorInvoicePayment): bool
    {
        return $this->allowsAnyConsistentChildRecordPermission($user, [
            SystemPermission::PurchaseOrdersView,
            SystemPermission::PurchaseOrdersManage,
        ], $vendorInvoicePayment, $vendorInvoicePayment->vendorInvoice);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::PurchaseOrdersManage);
    }

    public function update(User $user, VendorInvoicePayment $vendorInvoicePayment): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::PurchaseOrdersManage,
            $vendorInvoicePayment,
            $vendorInvoicePayment->vendorInvoice,
        );
    }

    public function delete(User $user, VendorInvoicePayment $vendorInvoicePayment): bool
    {
        return $this->allowsConsistentChildRecordPermission(
            $user,
            SystemPermission::PurchaseOrdersManage,
            $vendorInvoicePayment,
            $vendorInvoicePayment->vendorInvoice,
        );
    }
}
