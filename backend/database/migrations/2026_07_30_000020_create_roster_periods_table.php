<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Monthly shift-roster proposal per department (FR-ATT-8 extension). A unit head
 * drafts one month's roster for a department, submits it, and a director approves.
 * Only an APPROVED period's assignments are effective for attendance/payroll.
 * FORCE RLS via enable_rls_roster_periods.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roster_periods', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table);
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            // draft → submitted → approved | rejected
            $table->string('status', 16)->default('draft');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['tenant_id', 'department_id', 'year', 'month']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_periods');
    }
};
