import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'

export type MyPayslip = {
  id: number
  period_year: number
  period_month: number
  type: string
  gross: number
  bpjs_employee: number
  pph21: number
  other_deductions: number
  net: number
}

export function useMyPayslips() {
  return useQuery({
    queryKey: ['my-payslips'],
    queryFn: async () => (await api.get<{ data: MyPayslip[] }>('/ess/payslips')).data.data,
  })
}

/** Download own payslip PDF (authorized for the owner via PayslipPolicy). */
export async function downloadMyPayslipPdf(id: number, filename: string) {
  const { data } = await api.get(`/payroll/payslips/${id}/pdf`, { responseType: 'blob' })
  const url = URL.createObjectURL(data)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}
