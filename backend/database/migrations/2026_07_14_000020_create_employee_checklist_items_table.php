<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Onboarding / offboarding checklists (FR-CORE-7, FR-CORE-9). One row per task per employee.
 * FORCE RLS via enable_rls_m5.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_checklist_items', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            $table->string('type', 16); // onboarding | offboarding
            $table->string('title');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_done')->default(false);
            $table->timestampTz('done_at')->nullable();
            $table->unsignedBigInteger('done_by')->nullable();

            $table->timestampsTz();

            $table->index(['tenant_id', 'employee_id', 'type']);
        });

        DB::statement("ALTER TABLE employee_checklist_items ADD CONSTRAINT checklist_type_check CHECK (type IN ('onboarding','offboarding'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_checklist_items');
    }
};
