<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * In-app notifications (FR-ESS-5). App-level, custom schema per PRD §9.8 (NOT Laravel's
 * morph-based DatabaseNotification). One row per recipient user. FORCE RLS via enable_rls_m4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->string('type', 64);        // leave.submitted | leave.decided | overtime.* | reimbursement.* ...
            $table->string('title');
            $table->text('body')->nullable();
            $table->jsonb('data')->nullable();  // { url, request_id, ... }
            $table->timestampTz('read_at')->nullable();

            $table->timestampsTz();

            $table->index(['tenant_id', 'user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
