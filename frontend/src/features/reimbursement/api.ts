import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type ReimbursementCategory = {
  id: number
  code: string
  name: string
  requires_receipt: boolean
  taxable: boolean
  max_amount: string | null
  active: boolean
}

export type ReimbursementRequest = {
  id: number
  employee_id: number
  reimbursement_category_id: number
  expense_date: string
  amount: string
  description: string | null
  pay_via_payroll: boolean
  status: 'pending' | 'approved' | 'rejected' | 'paid'
  employee: { id: number; employee_number: string; full_name: string } | null
  category: { id: number; code: string; name: string } | null
}

type Paginated<T> = { data: T[] }

export function useReimbursementCategories() {
  return useQuery({
    queryKey: ['reimbursement-categories'],
    queryFn: async () => {
      const { data } = await api.get<{ data: ReimbursementCategory[] }>('/reimbursement/categories')
      return data.data
    },
  })
}

export function useReimbursements() {
  return useQuery({
    queryKey: ['reimbursements'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<ReimbursementRequest>>('/reimbursement/requests')
      return data.data
    },
  })
}

export function useCreateReimbursement() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { reimbursement_category_id: number; expense_date: string; amount: number; description?: string }) => {
      const { data } = await api.post<{ data: ReimbursementRequest }>('/reimbursement/requests', payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['reimbursements'] }),
  })
}

export function useActReimbursement() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { id: number; action: 'approve' | 'reject' | 'pay' }) => {
      const { data } = await api.post<{ data: ReimbursementRequest }>(`/reimbursement/requests/${payload.id}/${payload.action}`)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['reimbursements'] }),
  })
}
