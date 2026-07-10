import type * as React from 'react'
import { Link, useParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { downloadDisbursement, downloadPayslipPdf, downloadReportCsv, useActApproval, usePayslips, useRunApprovals } from './api'
import type { Payslip } from './types'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button, buttonVariants } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { useCan } from '@/lib/can'
import { Badge } from '@/components/ui/badge'

const APPROVAL_STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  pending: 'warning',
  approved: 'success',
  rejected: 'destructive',
}

function ApprovalChain({ runId }: { runId: number }) {
  const { t } = useTranslation()
  const { data: steps = [] } = useRunApprovals(runId)
  const act = useActApproval(runId)

  if (steps.length === 0) return null

  // The one step that can be acted next = earliest still-pending step.
  const nextPending = steps.find((s) => s.status === 'pending')

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('payroll.approval_chain')}</CardTitle>
      </CardHeader>
      <CardContent>
        <div className="flex flex-wrap items-center gap-4">
          {steps.map((step, i) => {
            const isNext = nextPending?.id === step.id
            return (
              <div key={step.id} className="flex items-center gap-2">
                <div className="flex flex-col gap-1">
                  <span className="text-sm font-medium">
                    {i + 1}. {step.stage}
                  </span>
                  <Badge variant={APPROVAL_STATUS_VARIANT[step.status] ?? 'neutral'}>{step.status}</Badge>
                  {isNext && step.can_act && (
                    <div className="flex gap-1">
                      <Button
                        size="sm"
                        disabled={act.isPending}
                        onClick={() => act.mutate({ approvalId: step.id, decision: 'approved' })}
                      >
                        {t('payroll.approve')}
                      </Button>
                      <Button
                        size="sm"
                        variant="outline"
                        disabled={act.isPending}
                        onClick={() => act.mutate({ approvalId: step.id, decision: 'rejected' })}
                      >
                        {t('payroll.reject')}
                      </Button>
                    </div>
                  )}
                </div>
                {i < steps.length - 1 && <span className="text-muted-foreground">→</span>}
              </div>
            )
          })}
        </div>
      </CardContent>
    </Card>
  )
}

const rupiah = (v: string | number) =>
  'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v)))

export function PayrollRunDetailPage() {
  const { t } = useTranslation()
  const { runId } = useParams()
  const id = Number(runId)
  const { data, isLoading, isError } = usePayslips(id)
  const canSipp = useCan('report.sipp')
  const canPph21 = useCan('report.pph21')
  const canDisburse = useCan('payroll.disburse')

  const slips = data?.data ?? []

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-2xl font-bold tracking-tight">{t('payroll.payslips_title')}</h1>
        <div className="flex flex-wrap gap-2">
          {canSipp && (
            <Button variant="outline" size="sm" onClick={() => downloadReportCsv(id, 'sipp', `sipp-${id}.csv`)}>
              {t('payroll.export_sipp')}
            </Button>
          )}
          {canPph21 && (
            <Button variant="outline" size="sm" onClick={() => downloadReportCsv(id, 'pph21', `pph21-${id}.csv`)}>
              {t('payroll.export_pph21')}
            </Button>
          )}
          {canDisburse && (
            <Button variant="outline" size="sm" onClick={() => downloadDisbursement(id, `disbursement-${id}.csv`)}>
              {t('payroll.export_disbursement')}
            </Button>
          )}
          <Link to="/payroll" className={buttonVariants({ variant: 'outline', size: 'sm' })}>
            {t('common.back')}
          </Link>
        </div>
      </div>

      <ApprovalChain runId={id} />

      {isError && <p className="text-destructive text-sm">{t('payroll.load_error')}</p>}

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('payroll.employee')}</TableHead>
              <TableHead>PTKP</TableHead>
              <TableHead>TER</TableHead>
              <TableHead className="text-right">{t('payroll.gross')}</TableHead>
              <TableHead className="text-right">BPJS</TableHead>
              <TableHead className="text-right">PPh 21</TableHead>
              <TableHead className="text-right">{t('payroll.net')}</TableHead>
              <TableHead className="text-right">{t('payroll.actions')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {isLoading ? (
              <TableRow>
                <TableCell colSpan={8} className="text-muted-foreground">
                  {t('common.loading')}
                </TableCell>
              </TableRow>
            ) : slips.length === 0 ? (
              <TableRow>
                <TableCell colSpan={8} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              slips.map((slip: Payslip) => (
                <TableRow key={slip.id}>
                  <TableCell className="font-medium">
                    {slip.employee?.full_name ?? '—'}
                    <span className="text-muted-foreground block text-xs">
                      {slip.employee?.employee_number}
                    </span>
                  </TableCell>
                  <TableCell>{slip.ptkp_status ?? '—'}</TableCell>
                  <TableCell>{slip.ter_category ?? '—'}</TableCell>
                  <TableCell className="text-right">{rupiah(slip.gross)}</TableCell>
                  <TableCell className="text-right">{rupiah(slip.bpjs_employee)}</TableCell>
                  <TableCell className="text-right">{rupiah(slip.pph21)}</TableCell>
                  <TableCell className="text-right font-semibold">{rupiah(slip.net)}</TableCell>
                  <TableCell className="text-right">
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() =>
                        downloadPayslipPdf(slip.id, `slip-${slip.employee?.employee_number ?? slip.id}.pdf`)
                      }
                    >
                      {t('payroll.download_pdf')}
                    </Button>
                  </TableCell>
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>
    </div>
  )
}
