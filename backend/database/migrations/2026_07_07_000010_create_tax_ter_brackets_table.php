<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Monthly TER (Tarif Efektif Rata-rata) brackets — PP 58/2023 Lampiran, applied per PMK 168/2023.
 * Global/platform reference data (shared across tenants) — no tenant_id, no RLS.
 * Categories A (44 rows), B (40), C (41). `income_to = null` marks the top open-ended bracket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_ter_brackets', function (Blueprint $table) {
            $table->id();
            $table->char('category', 1);              // A | B | C
            $table->unsignedBigInteger('income_from'); // inclusive lower bound (rupiah/month)
            $table->unsignedBigInteger('income_to')->nullable(); // inclusive upper bound; null = open
            $table->decimal('rate', 6, 5);             // fraction, e.g. 0.00250 = 0,25%
            $table->date('effective_date');
            $table->timestampsTz();

            $table->index(['category', 'effective_date']);
            $table->unique(['category', 'income_from', 'effective_date']);
        });

        DB::statement("ALTER TABLE tax_ter_brackets ADD CONSTRAINT tax_ter_brackets_category_check CHECK (category IN ('A','B','C'))");
        DB::statement('ALTER TABLE tax_ter_brackets ADD CONSTRAINT tax_ter_brackets_range_check CHECK (income_to IS NULL OR income_to >= income_from)');
        DB::statement('ALTER TABLE tax_ter_brackets ADD CONSTRAINT tax_ter_brackets_rate_check CHECK (rate >= 0 AND rate <= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_ter_brackets');
    }
};
