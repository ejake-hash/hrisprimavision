<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Employee loans / kasbon (FR-PAY-9): request → approve → installments auto-deducted in payroll.
 * `remaining_balance` is decremented when a run that includes the installment is approved.
 * FORCE RLS (tenant-scoped).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            $table->string('reference')->nullable();
            $table->decimal('principal', 18, 2);
            $table->decimal('installment_amount', 18, 2);
            $table->unsignedSmallInteger('tenor_months');
            $table->unsignedSmallInteger('installments_paid')->default(0);
            $table->decimal('remaining_balance', 18, 2);

            $table->string('status', 16)->default('pending'); // pending|approved|active|settled|rejected
            $table->unsignedSmallInteger('start_year');
            $table->unsignedTinyInteger('start_month');

            $table->text('notes')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['tenant_id', 'employee_id', 'status']);
        });

        DB::statement("ALTER TABLE employee_loans ADD CONSTRAINT employee_loans_status_check CHECK (status IN ('pending','approved','active','settled','rejected'))");
        DB::statement('ALTER TABLE employee_loans ADD CONSTRAINT employee_loans_month_check CHECK (start_month BETWEEN 1 AND 12)');

        Rls::enable('employee_loans');
    }

    public function down(): void
    {
        Rls::disable('employee_loans');
        Schema::dropIfExists('employee_loans');
    }
};
