import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { Paginated, PayrollApproval, PayrollRun, Payslip } from './types'

export function usePayrollRuns() {
  return useQuery({
    queryKey: ['payroll-runs'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<PayrollRun>>('/payroll/runs')
      return data
    },
  })
}

export function useCreatePayrollRun() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { period_year: number; period_month: number; type?: string; pay_date?: string }) => {
      const { data } = await api.post<{ data: PayrollRun }>('/payroll/runs', payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['payroll-runs'] }),
  })
}

export function useCalculatePayrollRun() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (runId: number) => {
      const { data } = await api.post<{ data: PayrollRun }>(`/payroll/runs/${runId}/calculate`)
      return data.data
    },
    onSuccess: (run) => {
      qc.invalidateQueries({ queryKey: ['payroll-runs'] })
      qc.invalidateQueries({ queryKey: ['payslips', run.id] })
    },
  })
}

export function useCreateThr() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { period_year: number; period_month: number }) => {
      const { data } = await api.post<{ data: PayrollRun }>('/payroll/thr', payload)
      return data.data
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['payroll-runs'] }),
  })
}

export function useRunApprovals(runId: number) {
  return useQuery({
    queryKey: ['run-approvals', runId],
    queryFn: async () => {
      const { data } = await api.get<{ data: PayrollApproval[] }>(`/payroll/runs/${runId}/approvals`)
      return data.data
    },
  })
}

export function useActApproval(runId: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (payload: { approvalId: number; decision: 'approved' | 'rejected'; note?: string }) => {
      const { data } = await api.post<{ data: PayrollApproval[] }>(
        `/payroll/runs/${runId}/approvals/${payload.approvalId}`,
        { decision: payload.decision, note: payload.note },
      )
      return data.data
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['run-approvals', runId] })
      qc.invalidateQueries({ queryKey: ['payroll-runs'] })
    },
  })
}

export function usePayslips(runId: number) {
  return useQuery({
    queryKey: ['payslips', runId],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Payslip>>(`/payroll/runs/${runId}/payslips`)
      return data
    },
  })
}

/** Downloads a response blob (authenticated) as a browser file. */
async function downloadBlob(path: string, filename: string, params?: Record<string, string>) {
  const { data } = await api.get(path, { responseType: 'blob', params })
  const url = URL.createObjectURL(data as Blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}

/** Fetches the payslip PDF as a blob (authenticated) and triggers a browser download. */
export function downloadPayslipPdf(payslipId: number, filename: string) {
  return downloadBlob(`/payroll/payslips/${payslipId}/pdf`, filename)
}

/** Downloads a statutory report (SIPP or PPh 21) as CSV. */
export function downloadReportCsv(runId: number, report: 'sipp' | 'pph21', filename: string) {
  return downloadBlob(`/payroll/runs/${runId}/reports/${report}`, filename, { format: 'csv' })
}

/** Downloads the bank disbursement file for a run as CSV (FR-PAY-10). */
export function downloadDisbursement(runId: number, filename: string) {
  return downloadBlob(`/payroll/runs/${runId}/disbursement`, filename, { format: 'csv' })
}
