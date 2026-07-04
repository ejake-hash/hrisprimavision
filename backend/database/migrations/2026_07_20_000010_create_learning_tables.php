<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Learning / LMS (FR-LMS, PRD §9.11): courses → lessons, and per-employee enrollments with progress
 * and certificate on completion. FORCE RLS via enable_rls_m11.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->boolean('active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['tenant_id', 'active']);
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title');
            $table->string('content_type', 32)->nullable(); // video | scorm | pdf | text
            $table->string('content_path')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();
            $table->index(['tenant_id', 'course_id']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('progress', 5, 2)->default(0); // 0..100
            $table->timestampTz('completed_at')->nullable();
            $table->string('certificate_path')->nullable();
            $table->timestampsTz();
            $table->unique(['tenant_id', 'course_id', 'employee_id']);
            $table->index(['tenant_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('courses');
    }
};
