import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type AttendanceRecord = {
  id: number
  employee_id: number
  work_date: string
  clock_in: string | null
  clock_out: string | null
  status: string
  work_mode?: 'office' | 'wfh' | 'remote'
  work_minutes: number
  late_minutes: number
  employee: { id: number; employee_number: string; full_name: string } | null
}

export type OvertimeRequest = {
  id: number
  employee_id: number
  work_date: string
  hours: string
  multiplier_units: string
  holiday: boolean
  reason: string | null
  status: 'pending' | 'approved' | 'rejected'
  employee: { id: number; employee_number: string; full_name: string } | null
}

type Paginated<T> = { data: T[] }

export function useAttendanceRecords(month: string) {
  return useQuery({
    queryKey: ['attendance', month],
    queryFn: async () => {
      const { data } = await api.get<Paginated<AttendanceRecord>>('/attendance/records', { params: { month } })
      return data.data
    },
  })
}

type ClockVars = 'clock-in' | 'clock-out' | { action: 'clock-in' | 'clock-out'; workMode?: 'office' | 'wfh' | 'remote' }

export function useClock() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (vars: ClockVars) => {
      const action = typeof vars === 'string' ? vars : vars.action
      const workMode = typeof vars === 'string' ? undefined : vars.workMode
      const body = action === 'clock-in' && workMode ? { work_mode: workMode } : undefined
      const { data } = await api.post<{ data: AttendanceRecord }>(`/attendance/${action}`, body)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['attendance'] }),
  })
}

export function useOvertimeRequests() {
  return useQuery({
    queryKey: ['overtime'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<OvertimeRequest>>('/overtime')
      return data.data
    },
  })
}

export function useCreateOvertime() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { work_date: string; hours: number; holiday?: boolean; reason?: string }) => {
      const { data } = await api.post<{ data: OvertimeRequest }>('/overtime', payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['overtime'] }),
  })
}

export function useActOvertime() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { id: number; decision: 'approved' | 'rejected' }) => {
      const { data } = await api.post<{ data: OvertimeRequest }>(`/overtime/${payload.id}/act`, { decision: payload.decision })
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['overtime'] }),
  })
}
