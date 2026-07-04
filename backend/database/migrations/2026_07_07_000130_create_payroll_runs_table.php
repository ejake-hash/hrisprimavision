<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payroll run per tenant per period (FR-PAY-1). Idempotent: unique(tenant, year, month, type)
 * prevents double-running a period. Totals are denormalized summaries of the child payslips.
 * FORCE RLS via enable_rls_m2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month'); // 1..12 (THR uses payment month)
            $table->string('type', 16)->default('regular'); // regular | thr | bonus
            $table->string('status', 16)->default('draft'); // draft|calculating|calculated|approved|paid|locked|failed
            $table->date('pay_date')->nullable();

            $table->decimal('total_gross', 20, 2)->default(0);
            $table->decimal('total_deductions', 20, 2)->default(0);
            $table->decimal('total_bpjs_employee', 20, 2)->default(0);
            $table->decimal('total_bpjs_company', 20, 2)->default(0);
            $table->decimal('total_pph21', 20, 2)->default(0);
            $table->decimal('total_net', 20, 2)->default(0);
            $table->unsignedInteger('employee_count')->default(0);

            $table->text('notes')->nullable();
            $table->timestampTz('calculated_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['tenant_id', 'period_year', 'period_month', 'type']);
        });

        DB::statement("ALTER TABLE payroll_runs ADD CONSTRAINT payroll_runs_type_check CHECK (type IN ('regular','thr','bonus'))");
        DB::statement("ALTER TABLE payroll_runs ADD CONSTRAINT payroll_runs_status_check CHECK (status IN ('draft','calculating','calculated','approved','paid','locked','failed'))");
        DB::statement('ALTER TABLE payroll_runs ADD CONSTRAINT payroll_runs_month_check CHECK (period_month BETWEEN 1 AND 12)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_runs');
    }
};
