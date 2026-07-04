<?php

namespace App\Domains\Payroll\Policies;

use App\Domains\Payroll\Models\EmployeeLoan;
use App\Models\User;

class EmployeeLoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('loan.approve') || $user->can('payroll.view');
    }

    public function approve(User $user, EmployeeLoan $loan): bool
    {
        return $user->can('loan.approve');
    }
}
