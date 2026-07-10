<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Make overtime configurable beyond hour-based PP 35/2021: a per-tenant category
 * (config: overtime.categories) selects a payout basis (pp35 | per_minute |
 * per_hour | per_day | leave_credit). `minutes` records the raw entered minutes
 * (for minute-based entry with a loyalty deduction), `quantity` holds day-counts
 * for per-day categories, and `hours` becomes nullable for non-time categories.
 * category = null means the legacy LEMBUR/PP35 path, so existing rows are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->string('category', 32)->nullable()->after('holiday'); // null => LEMBUR (pp35)
            $table->unsignedInteger('minutes')->nullable()->after('hours'); // raw entered minutes (audit)
            $table->decimal('quantity', 6, 2)->nullable()->after('minutes'); // day-count for per_day/leave_credit
        });

        DB::statement('ALTER TABLE overtime_requests ALTER COLUMN hours DROP NOT NULL');
        DB::statement('ALTER TABLE overtime_requests DROP CONSTRAINT IF EXISTS overtime_hours_check');
        DB::statement('ALTER TABLE overtime_requests ADD CONSTRAINT overtime_hours_check CHECK (hours IS NULL OR hours > 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE overtime_requests DROP CONSTRAINT IF EXISTS overtime_hours_check');
        DB::statement('ALTER TABLE overtime_requests ADD CONSTRAINT overtime_hours_check CHECK (hours > 0)');
        DB::statement('ALTER TABLE overtime_requests ALTER COLUMN hours SET NOT NULL');

        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropColumn(['category', 'minutes', 'quantity']);
        });
    }
};
