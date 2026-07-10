import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { downloadEmployeeCsv, useHeadcount, usePayrollCost, useTurnover } from './api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useCan } from '@/lib/can'

const rupiah = (v: number) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v))
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']

function Stat({ label, value }: { label: string; value: string | number }) {
  return (
    <Card>
      <CardContent className="pt-6">
        <p className="text-muted-foreground text-sm">{label}</p>
        <p className="text-3xl font-bold tracking-tight">{value}</p>
      </CardContent>
    </Card>
  )
}

function BreakdownBars({ title, rows }: { title: string; rows: { label: string; count: number }[] }) {
  const max = Math.max(1, ...rows.map((r) => r.count))
  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{title}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-2">
        {rows.length === 0 && <p className="text-muted-foreground text-sm">—</p>}
        {rows.map((r) => (
          <div key={r.label} className="space-y-1">
            <div className="flex justify-between text-sm">
              <span>{r.label}</span>
              <span className="font-medium">{r.count}</span>
            </div>
            <div className="bg-muted h-2 rounded">
              <div className="bg-primary h-2 rounded" style={{ width: `${(r.count / max) * 100}%` }} />
            </div>
          </div>
        ))}
      </CardContent>
    </Card>
  )
}

export function ReportingPage() {
  const { t } = useTranslation()
  const currentYear = new Date().getFullYear()
  const [year, setYear] = useState(currentYear)
  const canPayrollCost = useCan('payroll.view')
  const { data: hc } = useHeadcount()
  const { data: cost } = usePayrollCost(year, canPayrollCost)
  const { data: turnover } = useTurnover(year)
  const canExport = useCan('report.export')

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-2xl font-bold tracking-tight">{t('reporting.title')}</h1>
        {canExport && (
          <Button variant="outline" size="sm" onClick={() => downloadEmployeeCsv()}>
            {t('reporting.export_employees')}
          </Button>
        )}
      </div>

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <Stat label={t('reporting.total_active')} value={hc?.total_active ?? '—'} />
        <Stat label={t('reporting.new_hires')} value={hc?.new_hires ?? '—'} />
        <Stat label={t('reporting.resignations')} value={hc?.resignations ?? '—'} />
        <Stat label={t('reporting.departments')} value={hc?.by_department.length ?? '—'} />
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <BreakdownBars
          title={t('reporting.by_department')}
          rows={(hc?.by_department ?? []).map((d) => ({ label: d.department, count: d.count }))}
        />
        <BreakdownBars title={t('reporting.by_employment_status')} rows={hc?.by_employment_status ?? []} />
        <BreakdownBars title={t('reporting.by_gender')} rows={hc?.by_gender ?? []} />
      </div>

      {turnover && (
        <Card>
          <CardHeader className="pb-2">
            <CardTitle className="text-base">{t('reporting.turnover')} {year}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
              <div>
                <p className="text-muted-foreground text-xs">{t('reporting.turnover_rate')}</p>
                <p className="text-2xl font-bold">{turnover.turnover_rate}%</p>
              </div>
              <div>
                <p className="text-muted-foreground text-xs">{t('reporting.hires')}</p>
                <p className="text-2xl font-bold text-green-600">{turnover.total_hires}</p>
              </div>
              <div>
                <p className="text-muted-foreground text-xs">{t('reporting.resign')}</p>
                <p className="text-2xl font-bold text-red-600">{turnover.total_resignations}</p>
              </div>
              <div>
                <p className="text-muted-foreground text-xs">{t('reporting.total_active')}</p>
                <p className="text-2xl font-bold">{turnover.active_now}</p>
              </div>
            </div>
            <div className="flex items-end gap-1">
              {turnover.months.map((m) => {
                const max = Math.max(1, ...turnover.months.map((x) => Math.max(x.hires, x.resignations)))
                return (
                  <div key={m.month} className="flex flex-1 flex-col items-center gap-0.5">
                    <div className="flex h-16 w-full items-end justify-center gap-0.5">
                      <div className="w-1.5 rounded-t bg-green-500" style={{ height: `${(m.hires / max) * 100}%` }} title={`${m.hires} masuk`} />
                      <div className="w-1.5 rounded-t bg-red-400" style={{ height: `${(m.resignations / max) * 100}%` }} title={`${m.resignations} keluar`} />
                    </div>
                    <span className="text-muted-foreground text-[9px]">{MONTHS[m.month - 1]}</span>
                  </div>
                )
              })}
            </div>
          </CardContent>
        </Card>
      )}

      {canPayrollCost && (
      <Card>
        <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between space-y-0">
          <CardTitle className="text-base">{t('reporting.payroll_cost')}</CardTitle>
          <div className="flex items-center gap-2">
            <Button size="sm" variant="ghost" onClick={() => setYear((y) => y - 1)}>
              ‹
            </Button>
            <span className="text-sm font-medium">{year}</span>
            <Button size="sm" variant="ghost" onClick={() => setYear((y) => y + 1)} disabled={year >= currentYear}>
              ›
            </Button>
          </div>
        </CardHeader>
        <CardContent className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('reporting.month')}</TableHead>
                <TableHead className="text-right">{t('reporting.gross')}</TableHead>
                <TableHead className="text-right">{t('reporting.net')}</TableHead>
                <TableHead className="text-right">{t('reporting.bpjs_company')}</TableHead>
                <TableHead className="text-right">{t('reporting.pph21')}</TableHead>
                <TableHead className="text-right">{t('reporting.headcount')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {!cost || cost.months.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={6} className="text-muted-foreground">
                    {t('common.empty')}
                  </TableCell>
                </TableRow>
              ) : (
                cost.months.map((m) => (
                  <TableRow key={m.month}>
                    <TableCell className="font-medium">{MONTHS[m.month - 1]}</TableCell>
                    <TableCell className="text-right">{rupiah(m.gross)}</TableCell>
                    <TableCell className="text-right">{rupiah(m.net)}</TableCell>
                    <TableCell className="text-right">{rupiah(m.bpjs_company)}</TableCell>
                    <TableCell className="text-right">{rupiah(m.pph21)}</TableCell>
                    <TableCell className="text-right">{m.employee_count}</TableCell>
                  </TableRow>
                ))
              )}
            </TableBody>
          </Table>
        </CardContent>
      </Card>
      )}
    </div>
  )
}
