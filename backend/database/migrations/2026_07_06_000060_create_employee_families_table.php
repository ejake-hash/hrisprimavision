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
        Schema::create('employee_families', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship')->nullable();
            $table->date('birth_date')->nullable();
            $table->boolean('is_bpjs_dependent')->default(false);
            $table->timestampsTz();

            $table->index(['tenant_id', 'employee_id']);
        });

        DB::statement("ALTER TABLE employee_families ADD CONSTRAINT employee_families_relationship_check CHECK (relationship IS NULL OR relationship IN ('spouse','child','parent','parent_in_law','other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_families');
    }
};
