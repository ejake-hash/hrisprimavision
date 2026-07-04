import { create } from 'zustand'
import { persist } from 'zustand/middleware'

export type AuthUser = {
  id: number
  tenant_id: number | null
  name: string
  email: string
  phone: string | null
  status: string
  is_super_admin: boolean
}

export type Session = {
  token: string
  user: AuthUser
  roles: string[]
  permissions: string[]
}

type AuthState = {
  token: string | null
  user: AuthUser | null
  roles: string[]
  permissions: string[]
  setSession: (session: Session) => void
  setProfile: (profile: Omit<Session, 'token'>) => void
  clearSession: () => void
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set) => ({
      token: null,
      user: null,
      roles: [],
      permissions: [],
      setSession: ({ token, user, roles, permissions }) => set({ token, user, roles, permissions }),
      setProfile: ({ user, roles, permissions }) => set({ user, roles, permissions }),
      clearSession: () => set({ token: null, user: null, roles: [], permissions: [] }),
    }),
    { name: 'pv-auth' },
  ),
)
