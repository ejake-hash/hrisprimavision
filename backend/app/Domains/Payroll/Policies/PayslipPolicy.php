<?php

namespace App\Domains\Payroll\Policies;

use App\Domains\Payroll\Models\Payslip;
use App\Models\User;

class PayslipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payslip.view_any');
    }

    public function view(User $user, Payslip $payslip): bool
    {
        // Anyone with view_any, or the owning employee viewing their own slip.
        return $user->can('payslip.view_any')
            || ($user->can('payslip.view_own') && $user->employee_id === $payslip->employee_id);
    }
}
