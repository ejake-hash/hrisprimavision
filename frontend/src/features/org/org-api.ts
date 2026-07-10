import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Branch = { id: number; name: string; npwp: string | null; address: string | null; jkk_risk_group: string | null }
export type JobLevel = { id: number; name: string; rank: number | null; approval_role: string | null }
export type Department = { id: number; code: string; name: string; parent_id: number | null; branch_id: number | null }
export type Unit = { id: number; code: string; name: string; department_id: number | null }
export type Position = { id: number; title: string; department_id: number | null; job_level_id: number | null }

function useList<T>(path: string) {
  return useQuery({
    queryKey: ['org', path],
    queryFn: async () => (await api.get<{ data: T[] }>(`/org/${path}`)).data.data,
  })
}

function useSave(path: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, ...body }: { id?: number } & Record<string, unknown>) =>
      id ? (await api.put(`/org/${path}/${id}`, body)).data : (await api.post(`/org/${path}`, body)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['org', path] }),
  })
}

function useRemove(path: string) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/org/${path}/${id}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['org', path] }),
  })
}

export const useBranches = () => useList<Branch>('branches')
export const useSaveBranch = () => useSave('branches')
export const useDeleteBranch = () => useRemove('branches')

export const useJobLevels = () => useList<JobLevel>('job-levels')
export const useSaveJobLevel = () => useSave('job-levels')
export const useDeleteJobLevel = () => useRemove('job-levels')

export const useDepartments = () => useList<Department>('departments')
export const useSaveDepartment = () => useSave('departments')
export const useDeleteDepartment = () => useRemove('departments')

export const useUnits = () => useList<Unit>('units')
export const useSaveUnit = () => useSave('units')
export const useDeleteUnit = () => useRemove('units')

export const usePositions = () => useList<Position>('positions')
export const useSavePosition = () => useSave('positions')
export const useDeletePosition = () => useRemove('positions')
