import { Navigate, Outlet } from 'react-router-dom'
import { useAuthStore } from '@/stores/auth'

/** Route guard: renders children only if the user holds `permission` (or ANY of them if an array). */
export function RequirePermission({ permission }: { permission: string | string[] }) {
  const allowed = useAuthStore((s) => {
    if (s.user?.is_super_admin) return true
    const required = Array.isArray(permission) ? permission : [permission]
    return required.some((p) => s.permissions.includes(p))
  })

  if (!allowed) {
    return <Navigate to="/" replace />
  }

  return <Outlet />
}
