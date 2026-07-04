import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { LeaveBalance, LeaveRequest, LeaveType, Paginated } from './types'

export function useLeaveTypes() {
  return useQuery({
    queryKey: ['leave-types'],
    queryFn: async () => {
      const { data } = await api.get<{ data: LeaveType[] }>('/leave/types')
      return data.data
    },
  })
}

export function useLeaveBalances(year: number) {
  return useQuery({
    queryKey: ['leave-balances', year],
    queryFn: async () => {
      const { data } = await api.get<{ data: LeaveBalance[] }>('/leave/balances', { params: { year } })
      return data.data
    },
  })
}

export function useLeaveRequests(status?: string) {
  return useQuery({
    queryKey: ['leave-requests', status ?? 'all'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<LeaveRequest>>('/leave/requests', {
        params: status ? { status } : {},
      })
      return data.data
    },
  })
}

export function useCreateLeaveRequest() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { leave_type_id: number; start_date: string; end_date: string; reason?: string }) => {
      const { data } = await api.post<{ data: LeaveRequest }>('/leave/requests', payload)
      return data.data
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['leave-requests'] })
      qc.invalidateQueries({ queryKey: ['leave-balances'] })
    },
  })
}

export function useActLeaveRequest() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { id: number; action: 'approve' | 'reject' | 'cancel'; note?: string }) => {
      const { data } = await api.post<{ data: LeaveRequest }>(
        `/leave/requests/${payload.id}/${payload.action}`,
        { note: payload.note },
      )
      return data.data
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['leave-requests'] })
      qc.invalidateQueries({ queryKey: ['leave-balances'] })
    },
  })
}
