<?php

namespace App\Providers;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Policies\EmployeePolicy;
use App\Domains\Payroll\Models\EmployeeLoan;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Policies\EmployeeLoanPolicy;
use App\Domains\Payroll\Policies\PayrollRunPolicy;
use App\Domains\Payroll\Policies\PayslipPolicy;
use App\Domains\Payroll\Policies\SalaryComponentPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureAuthorization();
        $this->configureRateLimiting();
    }

    private function configureAuthorization(): void
    {
        // Platform Super Admin = any user with a null tenant_id; bypasses every gate.
        Gate::before(function ($user) {
            return $user->tenant_id === null ? true : null;
        });

        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(SalaryComponent::class, SalaryComponentPolicy::class);
        Gate::policy(PayrollRun::class, PayrollRunPolicy::class);
        Gate::policy(Payslip::class, PayslipPolicy::class);
        Gate::policy(EmployeeLoan::class, EmployeeLoanPolicy::class);
    }

    private function configureRateLimiting(): void
    {
        // Strict per email+IP on login.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        // Per authenticated user (fallback per IP for unauthenticated).
        RateLimiter::for('api', function (Request $request) {
            $user = $request->user();

            return $user
                ? Limit::perMinute(120)->by('user:'.$user->getAuthIdentifier())
                : Limit::perMinute(30)->by('ip:'.$request->ip());
        });
    }
}
