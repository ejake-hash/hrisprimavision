import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { EmployeeSalaryAssignment, MinimumWage, SalaryComponent } from './types'

export function useMinimumWages(year: number) {
  return useQuery({
    queryKey: ['minimum-wages', year],
    queryFn: async () => {
      const { data } = await api.get<{ data: MinimumWage[] }>('/payroll/minimum-wages', { params: { year } })
      return data.data
    },
  })
}

export function useSalaryComponents() {
  return useQuery({
    queryKey: ['salary-components'],
    queryFn: async () => {
      const { data } = await api.get<{ data: SalaryComponent[] }>('/payroll/salary-components')
      return data.data
    },
  })
}

export function useCreateSalaryComponent() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: {
      code: string
      name: string
      type: 'earning' | 'deduction'
      taxable: boolean
      is_bpjs_base: boolean
    }) => {
      const { data } = await api.post<{ data: SalaryComponent }>('/payroll/salary-components', payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['salary-components'] }),
  })
}

export function useDeleteSalaryComponent() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/payroll/salary-components/${id}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['salary-components'] }),
  })
}

export function useEmployeeSalary(employeeId: number | null) {
  return useQuery({
    queryKey: ['employee-salary', employeeId],
    enabled: employeeId != null,
    queryFn: async () => {
      const { data } = await api.get<{ data: EmployeeSalaryAssignment[] }>(
        `/payroll/employees/${employeeId}/salary`,
      )
      return data.data
    },
  })
}

export function useAssignSalary(employeeId: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: {
      salary_component_id: number
      amount: number
      effective_date: string
    }) => {
      const { data } = await api.post<{ data: EmployeeSalaryAssignment }>(
        `/payroll/employees/${employeeId}/salary`,
        payload,
      )
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['employee-salary', employeeId] }),
  })
}

export function useDeleteAssignment(employeeId: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (assignmentId: number) => {
      await api.delete(`/payroll/employees/${employeeId}/salary/${assignmentId}`)
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['employee-salary', employeeId] }),
  })
}
