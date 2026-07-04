<?php

namespace App\Domains\Payroll\Policies;

use App\Domains\Payroll\Models\PayrollRun;
use App\Models\User;

class PayrollRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payroll.view');
    }

    public function view(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.view');
    }

    public function run(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.run');
    }

    public function approve(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.approve');
    }

    public function lock(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.lock');
    }
}
