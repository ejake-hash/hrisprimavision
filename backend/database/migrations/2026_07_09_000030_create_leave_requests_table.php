<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Leave requests (FR-LV-3..4): submit → approve/reject. `days` is the computed working-day count.
 * Approval deducts the balance; a rejection/cancellation releases the pending hold.
 * FORCE RLS via enable_rls_m3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();

            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 6, 2);
            $table->text('reason')->nullable();
            $table->string('status', 16)->default('pending'); // pending|approved|rejected|cancelled

            $table->unsignedBigInteger('acted_by')->nullable();
            $table->timestampTz('acted_at')->nullable();
            $table->text('decision_note')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['tenant_id', 'employee_id', 'status']);
            $table->index(['tenant_id', 'status']);
        });

        DB::statement("ALTER TABLE leave_requests ADD CONSTRAINT leave_requests_status_check CHECK (status IN ('pending','approved','rejected','cancelled'))");
        DB::statement('ALTER TABLE leave_requests ADD CONSTRAINT leave_requests_date_check CHECK (end_date >= start_date)');
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
