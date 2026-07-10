import type * as React from 'react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  useActLeaveRequest,
  useCreateLeaveRequest,
  useLeaveBalances,
  useLeaveRequests,
  useLeaveTypes,
} from './api'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { useCan } from '@/lib/can'

const STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  pending: 'warning',
  approved: 'success',
  rejected: 'destructive',
  cancelled: 'destructive',
}

export function LeavePage() {
  const { t } = useTranslation()
  const year = new Date().getFullYear()

  const { data: types = [] } = useLeaveTypes()
  const { data: balances = [] } = useLeaveBalances(year)
  const { data: requests = [] } = useLeaveRequests()
  const create = useCreateLeaveRequest()
  const act = useActLeaveRequest()

  const canApprove = useCan('leave.approve')
  const canRequest = useCan('leave.request') || canApprove
  const isTeamView = useCan('leave.view_team')

  const [form, setForm] = useState({ leave_type_id: 0, start_date: '', end_date: '', reason: '' })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('leave.title')}</h1>

      {balances.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('leave.balances')}</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="flex flex-wrap gap-4">
              {balances.map((b) => (
                <div key={b.id} className="rounded-md border px-4 py-2">
                  <div className="text-sm font-medium">{b.leave_type?.name ?? b.leave_type_id}</div>
                  <div className="text-muted-foreground text-xs">
                    {t('leave.available')}: <span className="text-foreground font-semibold">{b.available}</span> /{' '}
                    {b.entitled} {t('leave.days')}
                  </div>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      )}

      {canRequest && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('leave.new_request')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault()
                if (!form.leave_type_id || !form.start_date || !form.end_date) return
                create.mutate(form, { onSuccess: () => setForm({ ...form, reason: '' }) })
              }}
            >
              <div className="space-y-1">
                <Label htmlFor="type">{t('leave.type')}</Label>
                <Select
                  id="type"
                  className="sm:w-auto"
                  value={form.leave_type_id}
                  onChange={(e) => setForm({ ...form, leave_type_id: Number(e.target.value) })}
                >
                  <option value={0}>—</option>
                  {types.map((tp) => (
                    <option key={tp.id} value={tp.id}>
                      {tp.name} {tp.paid ? '' : `(${t('leave.unpaid')})`}
                    </option>
                  ))}
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="start">{t('leave.start')}</Label>
                <Input id="start" type="date" value={form.start_date} onChange={(e) => setForm({ ...form, start_date: e.target.value })} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="end">{t('leave.end')}</Label>
                <Input id="end" type="date" value={form.end_date} onChange={(e) => setForm({ ...form, end_date: e.target.value })} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="reason">{t('leave.reason')}</Label>
                <Input id="reason" className="w-56" value={form.reason} onChange={(e) => setForm({ ...form, reason: e.target.value })} />
              </div>
              <Button type="submit" disabled={create.isPending}>
                {t('leave.submit')}
              </Button>
              {create.isError && <span className="text-destructive text-sm">{t('leave.request_error')}</span>}
            </form>
          </CardContent>
        </Card>
      )}

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              {isTeamView && <TableHead>{t('leave.employee')}</TableHead>}
              <TableHead>{t('leave.type')}</TableHead>
              <TableHead>{t('leave.period')}</TableHead>
              <TableHead className="text-right">{t('leave.days')}</TableHead>
              <TableHead>{t('payroll.status')}</TableHead>
              <TableHead className="text-right">{t('payroll.actions')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {requests.length === 0 ? (
              <TableRow>
                <TableCell colSpan={isTeamView ? 6 : 5} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              requests.map((r) => (
                <TableRow key={r.id}>
                  {isTeamView && <TableCell className="font-medium">{r.employee?.full_name ?? r.employee_id}</TableCell>}
                  <TableCell>{r.leave_type?.name ?? r.leave_type_id}</TableCell>
                  <TableCell>
                    {r.start_date} → {r.end_date}
                  </TableCell>
                  <TableCell className="text-right">{r.days}</TableCell>
                  <TableCell>
                    <Badge variant={STATUS_VARIANT[r.status] ?? 'neutral'}>{r.status}</Badge>
                  </TableCell>
                  <TableCell className="text-right">
                    <div className="flex justify-end gap-2">
                      {canApprove && r.status === 'pending' && (
                        <>
                          <Button size="sm" disabled={act.isPending} onClick={() => act.mutate({ id: r.id, action: 'approve' })}>
                            {t('leave.approve')}
                          </Button>
                          <Button size="sm" variant="outline" disabled={act.isPending} onClick={() => act.mutate({ id: r.id, action: 'reject' })}>
                            {t('leave.reject')}
                          </Button>
                        </>
                      )}
                      {r.status === 'pending' && (
                        <Button size="sm" variant="ghost" disabled={act.isPending} onClick={() => act.mutate({ id: r.id, action: 'cancel' })}>
                          {t('leave.cancel')}
                        </Button>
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
