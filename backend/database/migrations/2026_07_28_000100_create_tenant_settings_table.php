<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Generic per-tenant settings store (the configurability backbone). One row per
 * (tenant, key); `value` is jsonb so a setting can be a scalar, array, or object.
 * Features read defaults from config/tenant-settings.php and let a stored row
 * override — so business rules (payroll cutoff, overtime model, attendance grace,
 * deduction toggles) become configuration instead of hardcoded constants.
 * FORCE RLS via enable_rls_m14.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('key');
            $table->jsonb('value')->nullable();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_settings');
    }
};
