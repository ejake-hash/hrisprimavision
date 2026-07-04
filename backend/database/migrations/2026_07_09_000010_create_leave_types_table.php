<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Leave type definitions per tenant (FR-LV-1). `paid` drives payroll: unpaid leave days cut salary
 * (FR-LV-6). `default_quota_days` seeds annual balances. FORCE RLS via enable_rls_m3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('code');
            $table->string('name');
            $table->unsignedSmallInteger('default_quota_days')->default(0);
            $table->boolean('paid')->default(true);
            $table->boolean('requires_approval')->default(true);
            $table->boolean('active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['tenant_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
