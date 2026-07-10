<?php

namespace App\Domains\Attendance\Support;

use App\Domains\Core\Models\Department;
use App\Models\User;

/**
 * Resolves which departments a user may propose/manage rosters for.
 *
 * A holder of roster.view_any (HR, Director, super admin) is unrestricted. Everyone
 * else (a unit/section head with roster.propose) is scoped to their own department
 * and its descendants in the org tree.
 */
class RosterAccess
{
    /**
     * Department ids the user may act on, or null for "all departments" (unrestricted).
     * An empty array means the user is scoped but has no department (nothing allowed).
     */
    public function allowedDepartmentIds(User $user): ?array
    {
        if ($user->can('roster.view_any')) {
            return null;
        }

        $departmentId = $user->employee_id
            ? optional($user->employee)->department_id
            : null;

        return $departmentId === null ? [] : $this->subtreeIds((int) $departmentId);
    }

    public function canAccessDepartment(User $user, int $departmentId): bool
    {
        $allowed = $this->allowedDepartmentIds($user);

        return $allowed === null || in_array($departmentId, $allowed, true);
    }

    /** A department plus every descendant (tenant-scoped via the global TenantScope). */
    private function subtreeIds(int $rootId): array
    {
        $childrenByParent = Department::query()->get(['id', 'parent_id'])->groupBy('parent_id');

        $ids = [$rootId];
        $stack = [$rootId];

        while ($stack) {
            $current = array_pop($stack);
            foreach ($childrenByParent->get($current, collect()) as $child) {
                $ids[] = (int) $child->id;
                $stack[] = (int) $child->id;
            }
        }

        return array_values(array_unique($ids));
    }
}
