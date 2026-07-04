<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_levels', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table);
            $table->string('name');
            $table->integer('rank')->default(0);
            // Org token for the approval-chain resolver (unit_head/section_head/...).
            $table->string('approval_role')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement("ALTER TABLE job_levels ADD CONSTRAINT job_levels_approval_role_check CHECK (approval_role IS NULL OR approval_role IN ('unit_head','section_head','division_head','director'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('job_levels');
    }
};
