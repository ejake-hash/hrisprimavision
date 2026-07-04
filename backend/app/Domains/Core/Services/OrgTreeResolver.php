<?php

namespace App\Domains\Core\Services;

use Illuminate\Support\Facades\DB;

/**
 * Walks the org hierarchy (employees.manager_id). The recursive query runs
 * against the RLS-protected `employees` table, so results are already scoped to
 * the current tenant.
 */
class OrgTreeResolver
{
    /** Employee ids in the subtree rooted at $managerId (inclusive of the manager). */
    public function subtreeIds(int $managerId): array
    {
        $rows = DB::select(<<<'SQL'
            WITH RECURSIVE subtree AS (
                SELECT id FROM employees WHERE id = ?
                UNION ALL
                SELECT e.id FROM employees e
                JOIN subtree s ON e.manager_id = s.id
            )
            SELECT id FROM subtree
        SQL, [$managerId]);

        return array_map(static fn ($row) => (int) $row->id, $rows);
    }
}
