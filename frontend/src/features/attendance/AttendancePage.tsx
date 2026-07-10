import type * as React from 'react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  useActOvertime,
  useAttendanceRecords,
  useClock,
  useCreateOvertime,
  useOvertimeRequests,
} from './api'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useCan } from '@/lib/can'
import { Badge } from '@/components/ui/badge'

const fmtTime = (iso: string | null) => (iso ? new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '—')
const fmtHours = (min: number) => (min > 0 ? (min / 60).toFixed(1) + ' j' : '—')

const STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  present: 'success',
  late: 'warning',
  absent: 'destructive',
  leave: 'info',
  holiday: 'neutral',
  pending: 'warning',
  approved: 'success',
  rejected: 'destructive',
}

function StatusBadge({ value }: { value: string }) {
  return <Badge variant={STATUS_VARIANT[value] ?? 'neutral'}>{value}</Badge>
}

export function AttendancePage() {
  const { t } = useTranslation()
  const month = new Date().toISOString().slice(0, 7)

  const { data: records = [] } = useAttendanceRecords(month)
  const clock = useClock()
  const { data: overtime = [] } = useOvertimeRequests()
  const createOt = useCreateOvertime()
  const actOt = useActOvertime()

  const canClock = useCan('attendance.clock')
  const canApproveOt = useCan('overtime.approve')
  const canRequestOt = useCan('overtime.request') || canApproveOt

  const [ot, setOt] = useState({ work_date: '', hours: 1, holiday: false, reason: '' })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('attendance.title')}</h1>

      {canClock && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('attendance.clock')}</CardTitle>
          </CardHeader>
          <CardContent className="flex flex-wrap gap-3">
            <Button disabled={clock.isPending} onClick={() => clock.mutate('clock-in')}>
              {t('attendance.clock_in')}
            </Button>
            <Button variant="outline" disabled={clock.isPending} onClick={() => clock.mutate('clock-out')}>
              {t('attendance.clock_out')}
            </Button>
            {clock.isError && <span className="text-destructive self-center text-sm">{t('attendance.clock_error')}</span>}
          </CardContent>
        </Card>
      )}

      <Card>
        <CardHeader>
          <CardTitle className="text-base">{t('attendance.records')}</CardTitle>
        </CardHeader>
        <CardContent className="p-0 overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{t('attendance.date')}</TableHead>
                <TableHead>{t('attendance.in')}</TableHead>
                <TableHead>{t('attendance.out')}</TableHead>
                <TableHead className="text-right">{t('attendance.hours')}</TableHead>
                <TableHead>{t('payroll.status')}</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {records.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={5} className="text-muted-foreground">
                    {t('common.empty')}
                  </TableCell>
                </TableRow>
              ) : (
                records.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell className="font-medium">{r.work_date}</TableCell>
                    <TableCell>{fmtTime(r.clock_in)}</TableCell>
                    <TableCell>{fmtTime(r.clock_out)}</TableCell>
                    <TableCell className="text-right">{fmtHours(r.work_minutes)}</TableCell>
                    <TableCell>
                      <StatusBadge value={r.status} />
                      {r.late_minutes > 0 && <span className="text-muted-foreground ml-2 text-xs">+{r.late_minutes}m</span>}
                    </TableCell>
                  </TableRow>
                ))
              )}
            </TableBody>
          </Table>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">{t('attendance.overtime')}</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          {canRequestOt && (
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault()
                if (!ot.work_date || !ot.hours) return
                createOt.mutate(ot, { onSuccess: () => setOt({ ...ot, reason: '' }) })
              }}
            >
              <div className="space-y-1">
                <Label htmlFor="otdate">{t('attendance.date')}</Label>
                <Input id="otdate" type="date" value={ot.work_date} onChange={(e) => setOt({ ...ot, work_date: e.target.value })} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="othours">{t('attendance.ot_hours')}</Label>
                <Input id="othours" type="number" step="0.5" className="w-24" value={ot.hours} onChange={(e) => setOt({ ...ot, hours: Number(e.target.value) })} />
              </div>
              <label className="flex items-center gap-1.5 text-sm">
                <input type="checkbox" checked={ot.holiday} onChange={(e) => setOt({ ...ot, holiday: e.target.checked })} />
                {t('attendance.holiday')}
              </label>
              <Button type="submit" disabled={createOt.isPending}>
                {t('attendance.ot_submit')}
              </Button>
              {createOt.isError && <span className="text-destructive text-sm">{t('attendance.ot_error')}</span>}
            </form>
          )}

          <div className="rounded-md border overflow-x-auto">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>{t('attendance.date')}</TableHead>
                  <TableHead className="text-right">{t('attendance.ot_hours')}</TableHead>
                  <TableHead className="text-right">{t('attendance.ot_units')}</TableHead>
                  <TableHead>{t('payroll.status')}</TableHead>
                  <TableHead className="text-right">{t('payroll.actions')}</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {overtime.length === 0 ? (
                  <TableRow>
                    <TableCell colSpan={5} className="text-muted-foreground">
                      {t('common.empty')}
                    </TableCell>
                  </TableRow>
                ) : (
                  overtime.map((o) => (
                    <TableRow key={o.id}>
                      <TableCell className="font-medium">{o.work_date}</TableCell>
                      <TableCell className="text-right">{o.hours}</TableCell>
                      <TableCell className="text-right">{o.multiplier_units}</TableCell>
                      <TableCell>
                        <StatusBadge value={o.status} />
                      </TableCell>
                      <TableCell className="text-right">
                        {canApproveOt && o.status === 'pending' && (
                          <div className="flex justify-end gap-2">
                            <Button size="sm" disabled={actOt.isPending} onClick={() => actOt.mutate({ id: o.id, decision: 'approved' })}>
                              {t('leave.approve')}
                            </Button>
                            <Button size="sm" variant="outline" disabled={actOt.isPending} onClick={() => actOt.mutate({ id: o.id, decision: 'rejected' })}>
                              {t('leave.reject')}
                            </Button>
                          </div>
                        )}
                      </TableCell>
                    </TableRow>
                  ))
                )}
              </TableBody>
            </Table>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
