import { useAuthStore } from '@/stores/auth'

/** Management/admin capabilities that mark a user as an "office" user rather than plain staff. */
const ADMIN_PERMISSIONS = ['employee.view', 'payroll.view', 'report.view', 'recruitment.view', 'performance.manage']

/**
 * A "staff" user is an employee-facing account (ESS only) — no management capabilities.
 * These users land on the mobile self-service home instead of the admin dashboard.
 */
export function useIsStaff(): boolean {
  return useAuthStore((s) => {
    if (s.user?.is_super_admin) return false
    return !ADMIN_PERMISSIONS.some((p) => s.permissions.includes(p))
  })
}
