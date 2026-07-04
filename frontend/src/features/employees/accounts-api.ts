import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type AccountStatus = 'active' | 'invited' | 'disabled'

export type UserAccount = {
  id: number
  tenant_id: number | null
  name: string
  email: string
  phone: string | null
  status: AccountStatus
  is_super_admin: boolean
  last_login_at: string | null
  roles: string[]
  employee: { id: number; employee_number: string; full_name: string } | null
}

/** A tenant role and the access (permissions) it grants. */
export type RoleInfo = { name: string; permissions: string[] }

export type CreateAccountPayload = {
  name: string
  email: string
  password: string
  password_confirmation: string
  phone?: string | null
  employee_id?: number | null
  status?: AccountStatus
  roles?: string[]
}

export function useUserAccounts() {
  return useQuery({
    queryKey: ['user-accounts'],
    queryFn: async () => (await api.get<{ data: UserAccount[] }>('/users')).data.data,
  })
}

export function useRoles() {
  return useQuery({
    queryKey: ['roles'],
    queryFn: async () => (await api.get<{ data: RoleInfo[] }>('/roles')).data.data,
  })
}

export function useCreateUserAccount() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: CreateAccountPayload) =>
      (await api.post<{ data: UserAccount }>('/users', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['user-accounts'] }),
  })
}

export function useUpdateUserAccount() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({
      id,
      ...payload
    }: {
      id: number
      name?: string
      email?: string
      phone?: string | null
      employee_id?: number | null
      status?: AccountStatus
    }) => (await api.put<{ data: UserAccount }>(`/users/${id}`, payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['user-accounts'] }),
  })
}

export function useSyncUserRoles() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, roles }: { id: number; roles: string[] }) =>
      (await api.put<{ data: UserAccount }>(`/users/${id}/roles`, { roles })).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['user-accounts'] }),
  })
}

export function useResetUserPassword() {
  return useMutation({
    mutationFn: async ({
      id,
      password,
      password_confirmation,
    }: {
      id: number
      password: string
      password_confirmation: string
    }) => (await api.post(`/users/${id}/reset-password`, { password, password_confirmation })).data,
  })
}

export function useDeleteUserAccount() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/users/${id}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['user-accounts'] }),
  })
}
