import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Role = {
  id: number
  name: string
  permissions: string[]
  protected: boolean
  assigned_count: number
}

export type PermissionItem = { name: string; label: string }
export type PermissionGroup = { key: string; label: string; items: PermissionItem[] }

export function useRolesFull() {
  return useQuery({
    queryKey: ['roles-full'],
    queryFn: async () => (await api.get<{ data: Role[] }>('/roles')).data.data,
  })
}

export function usePermissionCatalog() {
  return useQuery({
    queryKey: ['permission-catalog'],
    queryFn: async () => (await api.get<{ data: PermissionGroup[] }>('/permissions')).data.data,
  })
}

function invalidate(qc: ReturnType<typeof useQueryClient>) {
  qc.invalidateQueries({ queryKey: ['roles-full'] })
  qc.invalidateQueries({ queryKey: ['roles'] })
}

export function useCreateRole() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { name: string; permissions: string[] }) =>
      (await api.post<{ data: Role }>('/roles', payload)).data.data,
    onSuccess: () => invalidate(qc),
  })
}

export function useUpdateRole() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, permissions }: { id: number; permissions: string[] }) =>
      (await api.put<{ data: Role }>(`/roles/${id}`, { permissions })).data.data,
    onSuccess: () => invalidate(qc),
  })
}

export function useDeleteRole() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/roles/${id}`)
    },
    onSuccess: () => invalidate(qc),
  })
}
