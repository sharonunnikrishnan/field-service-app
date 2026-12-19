<?php

namespace App\Policies;

use App\Enums\SystemPermission;
use App\Models\Expense;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantResources;

class ExpensePolicy
{
    use AuthorizesTenantResources;

    public function viewAny(User $user): bool
    {
        return $this->allowsAnyCompanyPermission($user, [
            SystemPermission::ExpensesView,
            SystemPermission::ExpensesManage,
        ]);
    }

    public function view(User $user, Expense $expense): bool
    {
        return $this->allowsAnyCompanyRecordPermission($user, [
            SystemPermission::ExpensesView,
            SystemPermission::ExpensesManage,
        ], $expense);
    }

    public function create(User $user): bool
    {
        return $this->allowsCompanyPermission($user, SystemPermission::ExpensesManage);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::ExpensesManage, $expense);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->allowsCompanyRecordPermission($user, SystemPermission::ExpensesManage, $expense);
    }
}
