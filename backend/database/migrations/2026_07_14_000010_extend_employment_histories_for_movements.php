<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Job movement F2 (FR-CORE-8): promotions/mutations/transfers recorded on employment_histories.
 * Adds department change + `applied_at` so a future-dated movement is stored now and applied to the
 * employee record on/after its effective_date (by the movements:apply-due command).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employment_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('from_department_id')->nullable()->after('to_position_id');
            $table->unsignedBigInteger('to_department_id')->nullable()->after('from_department_id');
            $table->timestampTz('applied_at')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('employment_histories', function (Blueprint $table) {
            $table->dropColumn(['from_department_id', 'to_department_id', 'applied_at']);
        });
    }
};
