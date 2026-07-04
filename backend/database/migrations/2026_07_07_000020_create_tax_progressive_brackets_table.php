<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Annual progressive PPh 21 brackets — Pasal 17 ayat (1) UU HPP.
 * Used for the December (Masa Pajak Terakhir) reconciliation and severance/THR annualization.
 * Global reference data — no tenant_id, no RLS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_progressive_brackets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('income_from'); // inclusive lower bound of annual PKP
            $table->unsignedBigInteger('income_to')->nullable();
            $table->decimal('rate', 6, 5);
            $table->date('effective_date');
            $table->timestampsTz();

            $table->unique(['income_from', 'effective_date']);
        });

        DB::statement('ALTER TABLE tax_progressive_brackets ADD CONSTRAINT tax_progressive_range_check CHECK (income_to IS NULL OR income_to >= income_from)');
        DB::statement('ALTER TABLE tax_progressive_brackets ADD CONSTRAINT tax_progressive_rate_check CHECK (rate >= 0 AND rate <= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_progressive_brackets');
    }
};
