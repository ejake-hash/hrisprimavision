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
        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('type');
            $table->string('number')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();          // null for PKWTT
            $table->decimal('base_salary', 18, 2)->nullable();
            $table->string('document_path')->nullable();
            $table->string('status')->default('active');
            $table->timestampsTz();

            $table->index(['tenant_id', 'employee_id']);
            $table->index(['tenant_id', 'end_date']);
        });

        DB::statement("ALTER TABLE employee_contracts ADD CONSTRAINT employee_contracts_type_check CHECK (type IN ('PKWT','PKWTT','probation'))");
        DB::statement("ALTER TABLE employee_contracts ADD CONSTRAINT employee_contracts_status_check CHECK (status IN ('active','ended','terminated'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_contracts');
    }
};
