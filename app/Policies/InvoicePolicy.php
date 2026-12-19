<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class InvoicePolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::InvoicesView,
            SystemPermission::InvoicesManage,
        ]);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::InvoicesView,
            SystemPermission::InvoicesManage,
        ], $invoice);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::InvoicesManage);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        if ($this->recordHasStatus($invoice, ['paid', 'cancelled'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::InvoicesManage, $invoice);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        if ($this->recordHasStatus($invoice, ['paid', 'partially_paid', 'cancelled'])) {
            return false;
        }

        return $this->allowsCompanyRecordPermission($user, SystemPermission::InvoicesManage, $invoice);
    }
}
