<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class InvoiceItemPolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::InvoicesView,
            SystemPermission::InvoicesManage,
        ]);
    }

    public function view(User $user, InvoiceItem $invoiceItem): bool
    {
        return $this->allowsAnyRelatedCompanyRecordPermission($user, [
            SystemPermission::InvoicesView,
            SystemPermission::InvoicesManage,
        ], $invoiceItem->invoice);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::InvoicesManage);
    }

    public function update(User $user, InvoiceItem $invoiceItem): bool
    {
        $invoice = $invoiceItem->invoice;

        if ($invoice !== null && $this->recordHasStatus($invoice, ['paid', 'cancelled'])) {
            return false;
        }

        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::InvoicesManage,
            $invoice,
        );
    }

    public function delete(User $user, InvoiceItem $invoiceItem): bool
    {
        $invoice = $invoiceItem->invoice;

        if ($invoice !== null && $this->recordHasStatus($invoice, ['paid', 'partially_paid', 'cancelled'])) {
            return false;
        }

        return $this->allowsRelatedCompanyRecordPermission(
            $user,
            SystemPermission::InvoicesManage,
            $invoice,
        );
    }
}
