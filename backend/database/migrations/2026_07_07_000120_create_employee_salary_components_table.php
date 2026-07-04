<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-employee recurring salary assignments (basic salary + fixed allowances/deductions),
 * versioned by effective_date so job movements (§FR-CORE-8) flow into the next payroll run.
 * The row active for a run's period is the latest one with effective_date <= period end and
 * (end_date IS NULL OR end_date >= period start). FORCE RLS via enable_rls_m2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_salary_components', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained('salary_components')->cascadeOnDelete();
            $table->decimal('amount', 18, 2);
            $table->date('effective_date');
            $table->date('end_date')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['tenant_id', 'employee_id', 'effective_date']);
        });

        DB::statement('ALTER TABLE employee_salary_components ADD CONSTRAINT emp_salary_comp_date_check CHECK (end_date IS NULL OR end_date >= effective_date)');
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salary_components');
    }
};
