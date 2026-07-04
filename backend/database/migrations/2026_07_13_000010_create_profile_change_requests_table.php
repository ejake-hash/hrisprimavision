<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Employee self-service profile change requests (FR-ESS-4). An employee submits proposed edits to
 * their own contact fields; sensitive changes require HR approval before being applied to the
 * employee record. FORCE RLS via enable_rls_m4b.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_change_requests', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->unsignedBigInteger('requested_by')->nullable(); // user who submitted

            $table->jsonb('changes'); // { field: newValue } for allowed fields only

            $table->string('status', 16)->default('pending'); // pending|approved|rejected
            $table->unsignedBigInteger('acted_by')->nullable();
            $table->timestampTz('acted_at')->nullable();
            $table->text('note')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['tenant_id', 'employee_id', 'status']);
            $table->index(['tenant_id', 'status']);
        });

        DB::statement("ALTER TABLE profile_change_requests ADD CONSTRAINT profile_change_status_check CHECK (status IN ('pending','approved','rejected'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_change_requests');
    }
};
