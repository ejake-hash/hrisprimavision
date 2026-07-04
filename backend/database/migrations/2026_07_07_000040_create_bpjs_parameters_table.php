<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BPJS contribution parameters per program (§6.1–6.2), each row versioned by effective_date
 * so historical payroll stays accurate when caps change (e.g. JP cap updates every March).
 * Global reference data. JKK rate is not stored here — it varies by risk class (see jkk_risk_classes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bpjs_parameters', function (Blueprint $table) {
            $table->id();
            $table->string('program', 16);                 // JHT|JP|JKK|JKM|JKP|KESEHATAN
            $table->decimal('employer_rate', 6, 5)->nullable(); // fraction of wage base
            $table->decimal('employee_rate', 6, 5)->nullable();
            $table->unsignedBigInteger('wage_cap')->nullable();   // max wage base; null = uncapped
            $table->string('wage_floor_type', 16)->nullable();    // e.g. 'UMK' for Kesehatan
            $table->text('notes')->nullable();
            $table->date('effective_date');
            $table->timestampsTz();

            $table->unique(['program', 'effective_date']);
        });

        DB::statement("ALTER TABLE bpjs_parameters ADD CONSTRAINT bpjs_program_check CHECK (program IN ('JHT','JP','JKK','JKM','JKP','KESEHATAN'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('bpjs_parameters');
    }
};
