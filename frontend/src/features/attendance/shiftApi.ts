import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Shift = {
  id: number
  name: string
  code: string | null
  department_id: number | null
  department?: { id: number; name: string } | null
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

export type ShiftInput = {
  name: string
  code?: string
  department_id?: number | null
  start_time: string
  end_time: string
  break_minutes?: number
  is_night?: boolean
}

export function useShifts(departmentId?: number | null) {
  return useQuery({
    queryKey: ['shifts', departmentId ?? 'all'],
    queryFn: async () =>
      (await api.get<{ data: Shift[] }>('/attendance/shifts', {
        params: departmentId ? { department_id: departmentId } : {},
      })).data.data,
  })
}

export function useCreateShift() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: ShiftInput) => (await api.post('/attendance/shifts', payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['shifts'] }),
  })
}

export function useUpdateShift() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, ...payload }: { id: number } & Partial<ShiftInput>) =>
      (await api.put(`/attendance/shifts/${id}`, payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['shifts'] }),
  })
}

export function useDeleteShift() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/attendance/shifts/${id}`)
    },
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

// ---- Monthly roster proposals (berjenjang approval) -------------------------

export type RosterStatus = 'draft' | 'submitted' | 'approved' | 'rejected'

export type RosterAssignment = {
  id: number
  work_date: string
  employee: { id: number; full_name: string } | null
  shift: { id: number; name: string; start_time: string; end_time: string } | null
}

export type RosterPeriod = {
  id: number
  department_id: number
  department: { id: number; name: string } | null
  year: number
  month: number
  status: RosterStatus
  note: string | null
  assignments_count: number
  submitted_at: string | null
  decided_at: string | null
  assignments?: RosterAssignment[]
}

export function useRosterPeriods(params?: { status?: RosterStatus; year?: number; month?: number }) {
  return useQuery({
    queryKey: ['roster-periods', params ?? {}],
    queryFn: async () => (await api.get<{ data: RosterPeriod[] }>('/attendance/roster-periods', { params })).data.data,
  })
}

export function useRosterPeriod(id: number | null) {
  return useQuery({
    queryKey: ['roster-period', id],
    enabled: id != null,
    queryFn: async () => (await api.get<{ data: RosterPeriod }>(`/attendance/roster-periods/${id}`)).data.data,
  })
}

export function useOpenDraftPeriod() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { department_id: number; year: number; month: number }) =>
      (await api.post<{ data: RosterPeriod }>('/attendance/roster-periods', payload)).data.data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['roster-periods'] }),
  })
}

export function useAssignToPeriod(periodId: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { shift_id: number; employee_ids: number[]; from: string; to: string }) =>
      (await api.post<{ data: RosterPeriod }>(`/attendance/roster-periods/${periodId}/assign`, payload)).data.data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['roster-period', periodId] })
      qc.invalidateQueries({ queryKey: ['roster-periods'] })
    },
  })
}

export function useRemovePeriodAssignment(periodId: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (assignmentId: number) => {
      await api.delete(`/attendance/roster-periods/${periodId}/assignments/${assignmentId}`)
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['roster-period', periodId] })
      qc.invalidateQueries({ queryKey: ['roster-periods'] })
    },
  })
}

export function useSubmitPeriod(periodId: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async () => (await api.post<{ data: RosterPeriod }>(`/attendance/roster-periods/${periodId}/submit`)).data.data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['roster-period', periodId] })
      qc.invalidateQueries({ queryKey: ['roster-periods'] })
    },
  })
}
