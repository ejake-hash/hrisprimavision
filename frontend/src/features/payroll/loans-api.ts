import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { EmployeeLoan, Paginated } from './types'

export function useLoans() {
  return useQuery({
    queryKey: ['loans'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<EmployeeLoan>>('/payroll/loans')
      return data
    },
  })
}

export function useCreateLoan() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: {
      employee_id: number
      principal: number
      tenor_months: number
      start_year: number
      start_month: number
      reference?: string
    }) => {
      const { data } = await api.post<{ data: EmployeeLoan }>('/payroll/loans', payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['loans'] }),
  })
}

export function useApproveLoan() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (loanId: number) => {
      const { data } = await api.post<{ data: EmployeeLoan }>(`/payroll/loans/${loanId}/approve`)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['loans'] }),
  })
}
