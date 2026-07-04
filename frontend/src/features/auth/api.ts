import { useMutation } from '@tanstack/react-query'
import { api } from '@/lib/api'
import { useAuthStore, type AuthUser, type Session } from '@/stores/auth'

type LoginPayload = { email: string; password: string }

type ChangePasswordPayload = {
  current_password: string
  password: string
  password_confirmation: string
}

export function useLogin() {
  const setSession = useAuthStore((s) => s.setSession)

  return useMutation({
    mutationFn: async (payload: LoginPayload): Promise<Session> => {
      const { data } = await api.post<Session>('/auth/login', payload)
      return data
    },
    onSuccess: (session) => setSession(session),
  })
}

export function useLogout() {
  const clearSession = useAuthStore((s) => s.clearSession)

  return useMutation({
    mutationFn: async () => {
      await api.post('/auth/logout')
    },
    onSettled: () => clearSession(),
  })
}

/** Self-service: change the current user's own password. */
export function useChangePassword() {
  return useMutation({
    mutationFn: async (payload: ChangePasswordPayload) => {
      await api.post('/auth/change-password', payload)
    },
  })
}

/** Refresh the current user's profile (roles/permissions) without re-login. */
export function useRefreshProfile() {
  const setProfile = useAuthStore((s) => s.setProfile)

  return useMutation({
    mutationFn: async () => {
      const { data } = await api.get<{ user: AuthUser; roles: string[]; permissions: string[] }>('/auth/me')
      return data
    },
    onSuccess: (profile) => setProfile(profile),
  })
}
