import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Movement = {
  id: number
  employee_id: number
  event_type: string
  effective_date: string
  from_position_id: number | null
  to_position_id: number | null
  from_department_id: number | null
  to_department_id: number | null
  from_salary: string | null
  to_salary: string | null
  note: string | null
  applied_at: string | null
}

export type ChecklistItem = {
  id: number
  employee_id: number
  type: 'onboarding' | 'offboarding'
  title: string
  position: number
  is_done: boolean
}

export function useMovements(employeeId: number | null) {
  return useQuery({
    queryKey: ['movements', employeeId],
    enabled: !!employeeId,
    queryFn: async () => {
      const { data } = await api.get<{ data: Movement[] }>(`/employees/${employeeId}/movements`)
      return data.data
    },
  })
}

export function useRecordMovement(employeeId: number | null) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: {
      effective_date: string
      event_type: string
      to_position_id?: number | null
      to_department_id?: number | null
      to_base_salary?: number | null
      note?: string
    }) => {
      const { data } = await api.post<{ data: Movement }>(`/employees/${employeeId}/movements`, payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['movements', employeeId] }),
  })
}

export function useChecklist(employeeId: number | null) {
  return useQuery({
    queryKey: ['checklist', employeeId],
    enabled: !!employeeId,
    queryFn: async () => {
      const { data } = await api.get<{ data: ChecklistItem[] }>(`/employees/${employeeId}/checklist`)
      return data.data
    },
  })
}

export function useStartChecklist(employeeId: number | null) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (type: 'onboarding' | 'offboarding') => {
      const { data } = await api.post(`/employees/${employeeId}/checklist`, { type })
      return data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['checklist', employeeId] }),
  })
}

export function useToggleChecklistItem(employeeId: number | null) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, is_done }: { id: number; is_done: boolean }) => {
      const { data } = await api.post(`/checklist-items/${id}/toggle`, { is_done })
      return data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['checklist', employeeId] }),
  })
}
