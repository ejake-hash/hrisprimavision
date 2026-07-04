<?php

namespace App\Domains\Payroll\Policies;

use App\Domains\Payroll\Models\SalaryComponent;
use App\Models\User;

class SalaryComponentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payroll.view');
    }

    public function view(User $user, SalaryComponent $component): bool
    {
        return $user->can('payroll.view');
    }

    public function create(User $user): bool
    {
        return $user->can('payroll.configure');
    }

    public function update(User $user, SalaryComponent $component): bool
    {
        return $user->can('payroll.configure');
    }

    public function delete(User $user, SalaryComponent $component): bool
    {
        return $user->can('payroll.configure');
    }
}
