import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type Adjustment = {
  id: number
  employee_id: number
  period_year: number
  period_month: number
  kind: 'earning' | 'deduction'
  taxable: boolean
  amount: string
  reason: string
  status: 'pending' | 'applied' | 'void'
  employee?: { id: number; employee_number: string; full_name: string } | null
}

export function useAdjustments() {
  return useQuery({
    queryKey: ['adjustments'],
    queryFn: async () => (await api.get<{ data: Adjustment[] }>('/payroll/adjustments')).data.data,
  })
}

export function useCreateAdjustment() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: {
      employee_id: number
      period_year: number
      period_month: number
      kind: 'earning' | 'deduction'
      amount: number
      reason: string
      taxable: boolean
    }) => (await api.post('/payroll/adjustments', payload)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['adjustments'] }),
  })
}

export function useVoidAdjustment() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => (await api.post(`/payroll/adjustments/${id}/void`)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['adjustments'] }),
  })
}
