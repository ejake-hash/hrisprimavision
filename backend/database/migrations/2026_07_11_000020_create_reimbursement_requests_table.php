<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reimbursement claims (FR-RB): submit → approve → pay. `pay_via_payroll` routes an approved claim
 * into the period payroll as an earning (FR-RB-4); otherwise it is disbursed separately.
 * FORCE RLS via enable_rls_m3c.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reimbursement_requests', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('reimbursement_category_id')->constrained('reimbursement_categories')->cascadeOnDelete();

            $table->date('expense_date');
            $table->decimal('amount', 18, 2);
            $table->text('description')->nullable();
            $table->string('receipt_path')->nullable();
            $table->boolean('pay_via_payroll')->default(true);

            $table->string('status', 16)->default('pending'); // pending|approved|rejected|paid
            $table->unsignedBigInteger('acted_by')->nullable();
            $table->timestampTz('acted_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->text('decision_note')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['tenant_id', 'employee_id', 'status']);
            $table->index(['tenant_id', 'status']);
        });

        DB::statement("ALTER TABLE reimbursement_requests ADD CONSTRAINT reimbursement_status_check CHECK (status IN ('pending','approved','rejected','paid'))");
        DB::statement('ALTER TABLE reimbursement_requests ADD CONSTRAINT reimbursement_amount_check CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reimbursement_requests');
    }
};
