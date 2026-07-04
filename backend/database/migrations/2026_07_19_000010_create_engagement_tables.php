<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Engagement (FR-ESS-7 announcements, FR-ENG-1 e-signature). Announcements broadcast to staff;
 * document_signatures track a lightweight acknowledge-to-sign flow. FORCE RLS via enable_rls_m10.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('title');
            $table->text('body');
            $table->string('audience', 32)->default('all'); // all | department:<id> | ...
            $table->timestampTz('published_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['tenant_id', 'published_at']);
        });

        Schema::create('document_signatures', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('title');
            $table->string('document_path')->nullable();
            $table->string('status', 16)->default('pending'); // pending | signed | declined
            $table->string('signer_name')->nullable();          // typed name at signing
            $table->timestampTz('signed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'employee_id', 'status']);
        });

        DB::statement("ALTER TABLE document_signatures ADD CONSTRAINT signature_status_check CHECK (status IN ('pending','signed','declined'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('document_signatures');
        Schema::dropIfExists('announcements');
    }
};
