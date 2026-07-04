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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('branch_id')->nullable()->constrained('company_branches')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('employees')->nullOnDelete();

            $table->string('employee_number');
            $table->string('full_name');
            $table->string('gender')->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();

            // Sensitive PII — encrypted at rest via Laravel casts (ciphertext in `nik`/`npwp`).
            // `nik_hash` is an HMAC blind index enabling equality lookup + per-tenant uniqueness.
            $table->text('nik')->nullable();
            $table->string('nik_hash', 64)->nullable();
            $table->text('npwp')->nullable();

            $table->string('ptkp_status')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('religion')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('bpjs_tk_number')->nullable();
            $table->string('bpjs_kesehatan_number')->nullable();
            $table->string('jkk_risk_group')->nullable();
            $table->date('join_date');
            $table->string('employment_status')->nullable();
            $table->date('resign_date')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status')->default('active');
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['tenant_id', 'employee_number']);
            $table->unique(['tenant_id', 'nik_hash']);
            $table->index(['tenant_id', 'department_id']);
            $table->index(['tenant_id', 'manager_id']);
        });

        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_gender_check CHECK (gender IS NULL OR gender IN ('M','F'))");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_ptkp_check CHECK (ptkp_status IS NULL OR ptkp_status IN ('TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3'))");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_employment_status_check CHECK (employment_status IS NULL OR employment_status IN ('probation','contract','permanent','resigned','terminated'))");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_status_check CHECK (status IN ('active','inactive'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
