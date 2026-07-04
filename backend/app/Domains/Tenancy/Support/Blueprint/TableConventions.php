<?php

namespace App\Domains\Tenancy\Support\Blueprint;

use Illuminate\Database\Schema\Blueprint;

/**
 * Centralizes the table conventions from the plan (§2.1) so every business-table
 * migration stays uniform: tenant FK, timestamptz, soft delete, audit columns.
 */
class TableConventions
{
    /** tenant_id bigint not null + FK to tenants + index. */
    public static function tenant(Blueprint $table, bool $index = true): void
    {
        $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();

        if ($index) {
            $table->index('tenant_id');
        }
    }

    /** created_at/updated_at (tz), deleted_at (tz), created_by/updated_by. */
    public static function audit(Blueprint $table): void
    {
        $table->timestampsTz();
        $table->softDeletesTz();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('updated_by')->nullable();
    }
}
