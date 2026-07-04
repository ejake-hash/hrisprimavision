<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-employee, per-type, per-year leave balance (FR-LV-2). `entitled` − `taken` = remaining.
 * `pending` tracks days locked by not-yet-approved requests. FORCE RLS via enable_rls_m3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('entitled', 6, 2)->default(0);
            $table->decimal('taken', 6, 2)->default(0);
            $table->decimal('pending', 6, 2)->default(0);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'employee_id', 'leave_type_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
