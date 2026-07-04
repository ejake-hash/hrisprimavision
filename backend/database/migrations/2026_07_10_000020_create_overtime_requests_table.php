<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Overtime requests (FR-ATT overtime, §6.7 PP 35/2021). `hours` = requested overtime hours;
 * `multiplier_units` = the pay-weighted hour-equivalent (hour-1 ×1.5, hour-2+ ×2 on workdays),
 * computed on submit. Approved units feed payroll: pay = upah/173 × multiplier_units.
 * FORCE RLS via enable_rls_m3b.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('work_date');
            $table->decimal('hours', 5, 2);
            $table->decimal('multiplier_units', 6, 3); // pay-weighted hours
            $table->boolean('holiday')->default(false);
            $table->text('reason')->nullable();
            $table->string('status', 16)->default('pending'); // pending|approved|rejected
            $table->unsignedBigInteger('acted_by')->nullable();
            $table->timestampTz('acted_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['tenant_id', 'employee_id', 'status']);
            $table->index(['tenant_id', 'work_date']);
        });

        DB::statement("ALTER TABLE overtime_requests ADD CONSTRAINT overtime_status_check CHECK (status IN ('pending','approved','rejected'))");
        DB::statement('ALTER TABLE overtime_requests ADD CONSTRAINT overtime_hours_check CHECK (hours > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};
