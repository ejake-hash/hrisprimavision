<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Annual PTKP (Penghasilan Tidak Kena Pajak) per marital/dependant status — UU HPP.
 * TK/0=54jt; +kawin 4,5jt; +tanggungan (maks 3) 4,5jt each. Global reference data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ptkp_amounts', function (Blueprint $table) {
            $table->id();
            $table->string('status', 8);                 // TK/0 .. K/3
            $table->unsignedBigInteger('annual_amount');  // rupiah/year
            $table->date('effective_date');
            $table->timestampsTz();

            $table->unique(['status', 'effective_date']);
        });

        DB::statement("ALTER TABLE ptkp_amounts ADD CONSTRAINT ptkp_status_check CHECK (status IN ('TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('ptkp_amounts');
    }
};
