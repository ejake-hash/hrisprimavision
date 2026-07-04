<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payroll adjustments — rapel / retro / koreksi antar-periode (FR-PAY-11). A pending adjustment for a
 * target (year, month) is picked up as a one-off earning/deduction line when that run is calculated,
 * and marked 'applied' on run approval (same lifecycle as payroll-routed reimbursements). FORCE RLS
 * via enable_rls_m8.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_adjustments', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->string('kind', 16);            // earning | deduction
            $table->boolean('taxable')->default(true);
            $table->decimal('amount', 18, 2);
            $table->string('reason');

            $table->string('status', 16)->default('pending'); // pending | applied | void
            $table->timestampTz('applied_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['tenant_id', 'employee_id', 'period_year', 'period_month', 'status']);
        });

        DB::statement("ALTER TABLE payroll_adjustments ADD CONSTRAINT adjustment_kind_check CHECK (kind IN ('earning','deduction'))");
        DB::statement("ALTER TABLE payroll_adjustments ADD CONSTRAINT adjustment_status_check CHECK (status IN ('pending','applied','void'))");
        DB::statement('ALTER TABLE payroll_adjustments ADD CONSTRAINT adjustment_amount_check CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_adjustments');
    }
};
