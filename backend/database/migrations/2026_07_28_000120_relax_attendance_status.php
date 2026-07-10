<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Make the attendance status set configurable per tenant. The original hardcoded
 * 5-value CHECK (present|late|absent|leave|holiday) blocked hospital codes like
 * ALPA/IZIN/SAKIT/DINAS_LUAR/LIBUR/ON_CALL. We drop the DB CHECK and validate
 * against the tenant-configurable list (config: attendance.statuses) at the app
 * layer instead. The existing varchar(16) column already fits the longer codes.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE attendance_records DROP CONSTRAINT IF EXISTS attendance_status_check');
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE attendance_records ADD CONSTRAINT attendance_status_check CHECK (status IN ('present','late','absent','leave','holiday'))");
    }
};
