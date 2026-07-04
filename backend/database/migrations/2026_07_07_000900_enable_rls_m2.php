<?php

use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;

/**
 * Layer 2 tenant isolation (FORCE RLS) for M2 Payroll tenant-scoped tables.
 * The regulatory reference tables (tax_ter_brackets, tax_progressive_brackets, ptkp_amounts,
 * bpjs_parameters, jkk_risk_classes, minimum_wages) are platform-global and intentionally
 * excluded — they carry no tenant_id and are shared read-only across all tenants.
 */
return new class extends Migration
{
    private array $tables = [
        'salary_components',
        'employee_salary_components',
        'payroll_runs',
        'payslips',
        'payslip_lines',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Rls::enable($table);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            Rls::disable($table);
        }
    }
};
