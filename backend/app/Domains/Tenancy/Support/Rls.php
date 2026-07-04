<?php

namespace App\Domains\Tenancy\Support;

use Illuminate\Support\Facades\DB;

/**
 * Emits Postgres Row-Level Security SQL (Layer 2 of tenant isolation).
 * FORCE is required because the app connects as the table owner, and owners
 * bypass RLS without it. The `true` in current_setting(..., true) makes a
 * missing GUC return NULL instead of erroring during migrate/seed.
 */
class Rls
{
    /**
     * Enable tenant-isolation RLS on a table keyed by `$column` (default tenant_id).
     * Use $column='id' for the tenants table itself.
     */
    public static function enable(string $table, string $column = 'tenant_id'): void
    {
        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");

        DB::statement(<<<SQL
            CREATE POLICY tenant_isolation ON {$table}
              USING ({$column} = nullif(current_setting('app.tenant_id', true), '')::bigint)
              WITH CHECK ({$column} = nullif(current_setting('app.tenant_id', true), '')::bigint)
        SQL);

        DB::statement(<<<SQL
            CREATE POLICY super_admin_bypass ON {$table}
              USING (current_setting('app.is_super_admin', true) = 'on')
              WITH CHECK (current_setting('app.is_super_admin', true) = 'on')
        SQL);
    }

    public static function disable(string $table): void
    {
        DB::statement("DROP POLICY IF EXISTS tenant_isolation ON {$table}");
        DB::statement("DROP POLICY IF EXISTS super_admin_bypass ON {$table}");
        DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
    }
}
