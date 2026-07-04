<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * UMP/UMK master per region per year (§6.6) — used as BPJS Kesehatan floor and salary-below-UMK
 * validation. Global reference data; tenants reference by region_code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minimum_wages', function (Blueprint $table) {
            $table->id();
            $table->string('region_code', 16);            // BPS/administrative code
            $table->string('region_name');
            $table->string('level', 16);                  // province | regency
            $table->unsignedBigInteger('amount');         // rupiah/month
            $table->unsignedSmallInteger('effective_year');
            $table->timestampsTz();

            $table->unique(['region_code', 'effective_year']);
            $table->index('effective_year');
        });

        DB::statement("ALTER TABLE minimum_wages ADD CONSTRAINT minimum_wages_level_check CHECK (level IN ('province','regency'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('minimum_wages');
    }
};
