<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** WFH / remote attendance (FR-ATT-7): record where the clock-in happened. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->string('work_mode', 16)->default('office')->after('status'); // office | wfh | remote
        });

        DB::statement("ALTER TABLE attendance_records ADD CONSTRAINT attendance_work_mode_check CHECK (work_mode IN ('office','wfh','remote'))");
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn('work_mode');
        });
    }
};
