<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-step payroll approval chain (FR-PAY-12): HR → Finance → Owner before finalisation & lock.
 * One row per step per run, acted sequentially. Audit trail = acted_by/acted_at/note per step.
 * The chain is (re)seeded each time a run is calculated (numbers changed → approvals restart).
 * FORCE RLS (tenant-scoped).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_approvals', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();

            $table->unsignedTinyInteger('sequence');     // 1,2,3…
            $table->string('stage');                     // HR | Finance | Owner
            $table->string('permission');                // required permission to act this step
            $table->string('status', 16)->default('pending'); // pending | approved | rejected
            $table->unsignedBigInteger('acted_by')->nullable();
            $table->timestampTz('acted_at')->nullable();
            $table->text('note')->nullable();
            $table->timestampsTz();

            $table->unique(['payroll_run_id', 'sequence']);
            $table->index(['tenant_id', 'payroll_run_id']);
        });

        DB::statement("ALTER TABLE payroll_approvals ADD CONSTRAINT payroll_approvals_status_check CHECK (status IN ('pending','approved','rejected'))");

        Rls::enable('payroll_approvals');
    }

    public function down(): void
    {
        Rls::disable('payroll_approvals');
        Schema::dropIfExists('payroll_approvals');
    }
};
