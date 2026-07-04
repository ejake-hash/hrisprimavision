<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daily attendance records (FR-ATT-1..6) — one row per employee per day. `work_minutes` and
 * `late_minutes` feed the payroll timesheet basis. FORCE RLS via enable_rls_m3b.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('work_date');
            $table->timestampTz('clock_in')->nullable();
            $table->timestampTz('clock_out')->nullable();
            $table->string('status', 16)->default('present'); // present|late|absent|leave|holiday
            $table->unsignedInteger('work_minutes')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->text('note')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'employee_id', 'work_date']);
            $table->index(['tenant_id', 'work_date']);
        });

        DB::statement("ALTER TABLE attendance_records ADD CONSTRAINT attendance_status_check CHECK (status IN ('present','late','absent','leave','holiday'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
