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
        Schema::create('employment_histories', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('event_type')->nullable();
            $table->date('effective_date');
            $table->unsignedBigInteger('from_position_id')->nullable();
            $table->unsignedBigInteger('to_position_id')->nullable();
            $table->decimal('from_salary', 18, 2)->nullable();
            $table->decimal('to_salary', 18, 2)->nullable();
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['tenant_id', 'employee_id']);
        });

        DB::statement("ALTER TABLE employment_histories ADD CONSTRAINT employment_histories_event_type_check CHECK (event_type IS NULL OR event_type IN ('hire','promotion','mutation','demotion','salary_change','resign','terminate'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('employment_histories');
    }
};
