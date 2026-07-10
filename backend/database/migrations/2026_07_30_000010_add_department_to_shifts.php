<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shift patterns become owned per-department (hospital units run different shift
 * patterns). Nullable so existing shifts and tenant-wide "umum" patterns keep
 * working (null = shared / not tied to one department).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('tenant_id')
                ->constrained('departments')->nullOnDelete();
            $table->index(['tenant_id', 'department_id']);
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'department_id']);
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
