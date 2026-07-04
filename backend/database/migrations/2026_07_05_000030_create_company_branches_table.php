<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('npwp')->nullable();
            $table->text('address')->nullable();
            $table->string('province_code')->nullable();
            $table->string('city_code')->nullable();
            $table->string('jkk_risk_group')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('tenant_id');
        });

        DB::statement("ALTER TABLE company_branches ADD CONSTRAINT company_branches_jkk_check CHECK (jkk_risk_group IS NULL OR jkk_risk_group IN ('very_low','low','medium','high','very_high'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('company_branches');
    }
};
