import { useAuthStore } from '@/stores/auth'

/** Imperative permission check (super admin short-circuits true). */
export function can(permission: string): boolean {
  const { user, permissions } = useAuthStore.getState()
  if (user?.is_super_admin) return true
  return permissions.includes(permission)
}

/** Reactive permission check for use inside components. */
export function useCan(permission: string): boolean {
  return useAuthStore((s) => (s.user?.is_super_admin ? true : s.permissions.includes(permission)))
}
