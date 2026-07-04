<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Line-item detail behind a payslip (each earning/deduction/statutory row shown on the slip).
 * `salary_component_id` is null for engine-generated statutory lines (BPJS, PPh 21, biaya jabatan).
 * FORCE RLS via enable_rls_m2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payslip_lines', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('payslip_id')->constrained('payslips')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->nullable()->constrained('salary_components')->nullOnDelete();

            $table->string('category', 16);   // earning | deduction | statutory
            $table->string('code');
            $table->string('name');
            $table->decimal('amount', 18, 2);
            $table->jsonb('meta')->nullable();
            $table->timestampsTz();

            $table->index(['tenant_id', 'payslip_id']);
        });

        DB::statement("ALTER TABLE payslip_lines ADD CONSTRAINT payslip_lines_category_check CHECK (category IN ('earning','deduction','statutory'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payslip_lines');
    }
};
