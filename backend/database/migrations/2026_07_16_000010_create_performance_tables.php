<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Performance (FR-PERF, PRD §9.10): review cycles, goals (OKR/KPI, cascading), and reviews with a
 * standardized rating + 9-box. FORCE RLS via enable_rls_m7.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_cycles', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('name');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('type', 16)->default('annual'); // annual | quarterly | project
            $table->string('status', 16)->default('draft'); // draft | active | closed
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('parent_goal_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->foreignId('cycle_id')->nullable()->constrained('review_cycles')->nullOnDelete();
            $table->string('type', 8)->default('okr'); // okr | kpi
            $table->string('title');
            $table->decimal('target', 18, 2)->nullable();
            $table->decimal('progress', 5, 2)->default(0); // 0..100
            $table->string('status', 16)->default('active'); // active | done | dropped
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['tenant_id', 'employee_id', 'cycle_id']);
        });

        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('cycle_id')->constrained('review_cycles')->cascadeOnDelete();
            $table->unsignedBigInteger('reviewer_id')->nullable(); // user id
            $table->decimal('rating', 4, 2)->nullable();          // e.g. 1..5
            $table->string('box9', 16)->nullable();               // 9-box placement
            $table->text('comments')->nullable();
            $table->string('status', 16)->default('draft');       // draft | submitted
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->unique(['tenant_id', 'employee_id', 'cycle_id']);
        });

        DB::statement("ALTER TABLE review_cycles ADD CONSTRAINT cycle_status_check CHECK (status IN ('draft','active','closed'))");
        DB::statement('ALTER TABLE goals ADD CONSTRAINT goal_progress_check CHECK (progress >= 0 AND progress <= 100)');
        DB::statement("ALTER TABLE performance_reviews ADD CONSTRAINT review_status_check CHECK (status IN ('draft','submitted'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_reviews');
        Schema::dropIfExists('goals');
        Schema::dropIfExists('review_cycles');
    }
};
