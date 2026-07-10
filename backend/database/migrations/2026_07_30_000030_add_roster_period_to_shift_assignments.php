<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link each roster entry to its proposal period. Null = a direct/legacy assignment
 * made by HR/admin (immediately effective). A non-null period is only effective once
 * that period is approved (see ShiftAssignment::scopeEffective).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->foreignId('roster_period_id')->nullable()->after('shift_id')
                ->constrained('roster_periods')->nullOnDelete();
            $table->index(['tenant_id', 'roster_period_id']);
        });
    }

    public function down(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'roster_period_id']);
            $table->dropConstrainedForeignId('roster_period_id');
        });
    }
};
