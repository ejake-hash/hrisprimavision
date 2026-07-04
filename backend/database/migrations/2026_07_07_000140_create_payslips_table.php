<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-employee payroll result within a run (FR-PAY-5). Stores the computed snapshot plus the
 * parameter versions used (audit trail, FR-PAY-13). Line-level detail lives in payslip_lines.
 * FORCE RLS via enable_rls_m2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            // Snapshot of tax status at calculation time.
            $table->string('ptkp_status', 8)->nullable();
            $table->char('ter_category', 1)->nullable();
            $table->unsignedTinyInteger('working_days')->nullable();
            $table->unsignedTinyInteger('paid_days')->nullable();

            // Money breakdown.
            $table->decimal('gross', 18, 2)->default(0);          // total earnings
            $table->decimal('taxable_gross', 18, 2)->default(0);  // bruto for PPh (incl. company BPJS taxable premiums)
            $table->decimal('bpjs_base', 18, 2)->default(0);      // wage base for BPJS
            $table->decimal('biaya_jabatan', 18, 2)->default(0);
            $table->decimal('bpjs_employee', 18, 2)->default(0);  // JHT+JP+Kesehatan employee portions
            $table->decimal('bpjs_company', 18, 2)->default(0);   // employer portions (incl. JKK/JKM)
            $table->decimal('pph21', 18, 2)->default(0);
            $table->decimal('other_deductions', 18, 2)->default(0);
            $table->decimal('net', 18, 2)->default(0);            // take-home

            $table->jsonb('breakdown')->nullable();   // full structured detail
            $table->jsonb('param_versions')->nullable(); // effective_dates of params used
            $table->timestampsTz();

            $table->unique(['tenant_id', 'payroll_run_id', 'employee_id']);
            $table->index(['tenant_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslips');
    }
};
