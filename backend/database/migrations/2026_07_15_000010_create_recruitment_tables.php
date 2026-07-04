<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Recruitment / ATS (FR-ATS, PRD §9.9): vacancies → candidates → applications (kanban pipeline)
 * → interviews. Hiring an application hands the candidate off to Core HR (FR-ATS-8). FORCE RLS via
 * enable_rls_m6.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->unsignedSmallInteger('openings')->default(1);
            $table->string('employment_type', 32)->nullable(); // PKWT | PKWTT | intern | ...
            $table->string('status', 16)->default('open');     // draft | open | closed
            $table->jsonb('posted_channels')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('resume_path')->nullable();
            $table->jsonb('parsed_data')->nullable();
            $table->string('source', 64)->nullable();          // jobstreet | linkedin | referral | ...
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['tenant_id', 'email']);
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('vacancy_id')->constrained('job_vacancies')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('stage', 16)->default('applied');   // applied|screening|interview|offer|hired|rejected
            $table->decimal('score', 5, 2)->nullable();
            $table->foreignId('hired_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->unique(['tenant_id', 'vacancy_id', 'candidate_id']);
            $table->index(['tenant_id', 'vacancy_id', 'stage']);
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->timestampTz('scheduled_at')->nullable();
            $table->unsignedBigInteger('interviewer_id')->nullable(); // user id
            $table->jsonb('scorecard')->nullable();
            $table->string('result', 16)->nullable();          // pending|pass|fail
            $table->text('note')->nullable();
            $table->timestampsTz();
            $table->index(['tenant_id', 'application_id']);
        });

        DB::statement("ALTER TABLE job_vacancies ADD CONSTRAINT vacancy_status_check CHECK (status IN ('draft','open','closed'))");
        DB::statement("ALTER TABLE applications ADD CONSTRAINT application_stage_check CHECK (stage IN ('applied','screening','interview','offer','hired','rejected'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('job_vacancies');
    }
};
