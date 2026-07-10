<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Absorb per-tenant employee attributes without a migration per client:
 *  - custom_fields (jsonb): arbitrary tenant-defined attributes.
 *  - fingerprint_id: the attendance-machine enrollment id (differs from NIP),
 *    unique per tenant, used later to match imported punches.
 * Also relax the employment_status CHECK so tenants can use their own vocabulary
 * (e.g. Indonesian PKWTT/PKWT); allowed values are now validated at the app layer
 * against the configurable list (config: employee.employment_statuses).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->jsonb('custom_fields')->nullable()->after('status');
            $table->string('fingerprint_id', 32)->nullable()->after('employee_number');
            $table->unique(['tenant_id', 'fingerprint_id']);
        });

        DB::statement('ALTER TABLE employees DROP CONSTRAINT IF EXISTS employees_employment_status_check');
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_employment_status_check CHECK (employment_status IS NULL OR employment_status IN ('probation','contract','permanent','resigned','terminated'))");

        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'fingerprint_id']);
            $table->dropColumn(['custom_fields', 'fingerprint_id']);
        });
    }
};
