<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * JKK (Jaminan Kecelakaan Kerja) risk classes I–V — PP 44/2015 (dipertahankan PP 49/2023).
 * Rate is 100% employer-borne; the class is chosen per company/unit (see employees.jkk_risk_group).
 * Global reference data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jkk_risk_classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_code', 4);          // I | II | III | IV | V
            $table->decimal('rate', 6, 5);            // fraction of wage
            $table->string('description')->nullable();
            $table->date('effective_date');
            $table->timestampsTz();

            $table->unique(['class_code', 'effective_date']);
        });

        DB::statement("ALTER TABLE jkk_risk_classes ADD CONSTRAINT jkk_class_check CHECK (class_code IN ('I','II','III','IV','V'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('jkk_risk_classes');
    }
};
