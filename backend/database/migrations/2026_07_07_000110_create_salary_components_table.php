<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Flexible earning/deduction component definitions per tenant (FR-PAY-2).
 * Flags drive the engine: `taxable` (enters bruto), `is_bpjs_base` (enters BPJS wage base),
 * `proratable` (prorated for mid-month join/resign). FORCE RLS via enable_rls_m2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('code');
            $table->string('name');
            $table->string('type', 16);          // earning | deduction
            $table->string('calc_type', 16)->default('fixed'); // fixed | variable | formula
            $table->boolean('taxable')->default(true);
            $table->boolean('is_bpjs_base')->default(true);
            $table->boolean('proratable')->default(false);
            $table->text('formula')->nullable();
            $table->boolean('active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'type']);
        });

        DB::statement("ALTER TABLE salary_components ADD CONSTRAINT salary_components_type_check CHECK (type IN ('earning','deduction'))");
        DB::statement("ALTER TABLE salary_components ADD CONSTRAINT salary_components_calc_check CHECK (calc_type IN ('fixed','variable','formula'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_components');
    }
};
