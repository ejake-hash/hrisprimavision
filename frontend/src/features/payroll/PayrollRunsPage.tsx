import type * as React from 'react'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { useCalculatePayrollRun, useCreatePayrollRun, useCreateThr, usePayrollRuns } from './api'
import type { PayrollRun } from './types'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button, buttonVariants } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { useCan } from '@/lib/can'
import { Badge } from '@/components/ui/badge'

const MONTHS = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]

const rupiah = (v: string | number) =>
  'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v)))

const STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  draft: 'warning',
  calculating: 'warning',
  calculated: 'success',
  approved: 'success',
  paid: 'success',
  locked: 'success',
  failed: 'destructive',
}

function StatusBadge({ status }: { status: string }) {
  return <Badge variant={STATUS_VARIANT[status] ?? 'neutral'}>{status}</Badge>
}

export function PayrollRunsPage() {
  const { t } = useTranslation()
  const now = new Date()
  const [year, setYear] = useState(now.getFullYear())
  const [month, setMonth] = useState(now.getMonth() + 1)

  const { data, isLoading, isError } = usePayrollRuns()
  const createRun = useCreatePayrollRun()
  const createThr = useCreateThr()
  const calculateRun = useCalculatePayrollRun()

  const canRun = useCan('payroll.run')
  const canViewSlips = useCan('payslip.view_any')

  const runs = data?.data ?? []

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('payroll.title')}</h1>

      {canRun && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('payroll.new_run')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault()
                createRun.mutate({ period_year: year, period_month: month })
              }}
            >
              <div className="space-y-1">
                <Label htmlFor="year">{t('payroll.year')}</Label>
                <Input
                  id="year"
                  type="number"
                  className="w-28"
                  value={year}
                  onChange={(e) => setYear(Number(e.target.value))}
                />
              </div>
              <div className="space-y-1">
                <Label htmlFor="month">{t('payroll.month')}</Label>
                <Select
                  id="month"
                  className="sm:w-auto"
                  value={month}
                  onChange={(e) => setMonth(Number(e.target.value))}
                >
                  {MONTHS.map((m, i) => (
                    <option key={m} value={i + 1}>
                      {m}
                    </option>
                  ))}
                </Select>
              </div>
              <Button type="submit" disabled={createRun.isPending}>
                {t('payroll.create_run')}
              </Button>
              <Button
                type="button"
                variant="outline"
                disabled={createThr.isPending}
                onClick={() => createThr.mutate({ period_year: year, period_month: month })}
              >
                {t('payroll.create_thr')}
              </Button>
              {createRun.isError && (
                <span className="text-destructive text-sm">{t('payroll.create_error')}</span>
              )}
            </form>
          </CardContent>
        </Card>
      )}

      {isError && <p className="text-destructive text-sm">{t('payroll.load_error')}</p>}

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('payroll.period')}</TableHead>
              <TableHead>{t('payroll.type')}</TableHead>
              <TableHead>{t('payroll.status')}</TableHead>
              <TableHead className="text-right">{t('payroll.employees')}</TableHead>
              <TableHead className="text-right">{t('payroll.total_net')}</TableHead>
              <TableHead className="text-right">{t('payroll.actions')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {isLoading ? (
              <TableRow>
                <TableCell colSpan={6} className="text-muted-foreground">
                  {t('common.loading')}
                </TableCell>
              </TableRow>
            ) : runs.length === 0 ? (
              <TableRow>
                <TableCell colSpan={6} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              runs.map((run: PayrollRun) => (
                <TableRow key={run.id}>
                  <TableCell className="font-medium">
                    {MONTHS[run.period_month - 1]} {run.period_year}
                  </TableCell>
                  <TableCell>{run.type}</TableCell>
                  <TableCell>
                    <StatusBadge status={run.status} />
                  </TableCell>
                  <TableCell className="text-right">{run.employee_count}</TableCell>
                  <TableCell className="text-right">{rupiah(run.totals.net)}</TableCell>
                  <TableCell>
                    <div className="flex justify-end gap-2">
                      {canRun && run.type === 'regular' && !['approved', 'paid', 'locked'].includes(run.status) && (
                        <Button
                          variant="outline"
                          size="sm"
                          disabled={calculateRun.isPending}
                          onClick={() => calculateRun.mutate(run.id)}
                        >
                          {t('payroll.calculate')}
                        </Button>
                      )}
                      {canViewSlips && (
                        <Link
                          to={`/payroll/runs/${run.id}`}
                          className={buttonVariants({ variant: 'outline', size: 'sm' })}
                        >
                          {t('payroll.view_slips')}
                        </Link>
                      )}
                    </div>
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
