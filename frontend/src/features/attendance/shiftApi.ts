import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Shift = {
  id: number
  name: string
  code: string | null
  start_time: string
  end_time: string
  break_minutes: number
  is_night: boolean
  active: boolean
}

export type RosterEntry = {
  id: number
  work_date: string
  employee?: { id: number; employee_number: string; full_name: string }
  shift?: { id: number; name: string; code: string | null; start_time: string; end_time: string }
}

export function useShifts() {
  return useQuery({ queryKey: ['shifts'], queryFn: async () => (await api.get<{ data: Shift[] }>('/attendance/shifts')).data.data })
}

export function useCreateShift() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { name: string; code?: string; start_time: string; end_time: string; break_minutes?: number; is_night?: boolean }) =>
      (await api.post('/attendance/shifts', payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['shifts'] }),
  })
}

export function useRoster(from: string, to: string, enabled: boolean) {
  return useQuery({
    queryKey: ['roster', from, to],
    enabled,
    queryFn: async () => (await api.get<{ data: RosterEntry[] }>('/attendance/roster', { params: { from, to } })).data.data,
  })
}

export function useAssignRoster() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { shift_id: number; employee_ids: number[]; from: string; to: string }) =>
      (await api.post('/attendance/roster/assign', payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['roster'] }),
  })
}
