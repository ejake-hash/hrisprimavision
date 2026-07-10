import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import { useAuthStore } from '@/stores/auth'

export type Breakdown = { label: string; count: number }
export type DeptBreakdown = { department_id: number | null; department: string; count: number }

export type Headcount = {
  total_active: number
  by_employment_status: Breakdown[]
  by_gender: Breakdown[]
  by_department: DeptBreakdown[]
  new_hires: number
  resignations: number
  period: { from: string; to: string }
}

export type PayrollCostMonth = {
  month: number
  gross: number
  net: number
  bpjs_company: number
  bpjs_employee: number
  pph21: number
  employee_count: number
}

export type PayrollCost = {
  year: number
  months: PayrollCostMonth[]
  total: { gross: number; net: number; bpjs_company: number; pph21: number }
}

export type Turnover = {
  year: number
  months: { month: number; hires: number; resignations: number }[]
  total_hires: number
  total_resignations: number
  active_now: number
  turnover_rate: number
}

export function useTurnover(year: number) {
  return useQuery({
    queryKey: ['reporting-turnover', year],
    queryFn: async () => {
      const { data } = await api.get<{ data: Turnover }>('/reporting/turnover', { params: { year } })
      return data.data
    },
  })
}

export function useHeadcount() {
  return useQuery({
    queryKey: ['reporting-headcount'],
    queryFn: async () => {
      const { data } = await api.get<{ data: Headcount }>('/reporting/headcount')
      return data.data
    },
  })
}

export function usePayrollCost(year: number, enabled = true) {
  return useQuery({
    enabled,
    queryKey: ['reporting-payroll-cost', year],
    queryFn: async () => {
      const { data } = await api.get<{ data: PayrollCost }>('/reporting/payroll-cost', { params: { year } })
      return data.data
    },
  })
}

/** Download the employee master export as a CSV file (auth token attached manually). */
export async function downloadEmployeeCsv() {
  const { token } = useAuthStore.getState()
  const base = import.meta.env.VITE_API_URL ?? 'http://localhost:8001/api/v1'
  const res = await fetch(`${base}/reporting/employees/export?format=csv`, {
    headers: { Authorization: `Bearer ${token}`, Accept: 'text/csv' },
  })
  const blob = await res.blob()
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `employees-${new Date().toISOString().slice(0, 10)}.csv`
  a.click()
  URL.revokeObjectURL(url)
}
