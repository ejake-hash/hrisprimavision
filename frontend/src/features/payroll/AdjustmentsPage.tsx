import type * as React from 'react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useAdjustments, useCreateAdjustment, useVoidAdjustment } from './adjustmentsApi'
import { useEmployees } from '@/features/employees/api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Badge } from '@/components/ui/badge'

const rupiah = (v: string | number) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v)))
const STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  pending: 'warning',
  applied: 'success',
  void: 'destructive',
}

export function AdjustmentsPage() {
  const { t } = useTranslation()
  const now = new Date()
  const { data: page } = useEmployees(null)
  const employees = page?.data ?? []
  const { data: adjustments = [] } = useAdjustments()
  const create = useCreateAdjustment()
  const voidAdj = useVoidAdjustment()

  const [form, setForm] = useState({
    employee_id: 0,
    period_year: now.getFullYear(),
    period_month: now.getMonth() + 1,
    kind: 'earning' as 'earning' | 'deduction',
    amount: 0,
    reason: '',
    taxable: true,
  })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('adjustments.title')}</h1>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">{t('adjustments.new')}</CardTitle>
        </CardHeader>
        <CardContent>
          <form
            className="flex flex-wrap items-end gap-3"
            onSubmit={(e) => {
              e.preventDefault()
              if (!form.employee_id || !form.amount || !form.reason.trim()) return
              create.mutate(form, { onSuccess: () => setForm({ ...form, amount: 0, reason: '' }) })
            }}
          >
            <div className="space-y-1">
              <Label>{t('adjustments.employee')}</Label>
              <Select className="sm:w-auto" value={form.employee_id} onChange={(e) => setForm({ ...form, employee_id: Number(e.target.value) })}>
                <option value={0}>—</option>
                {employees.map((emp) => (
                  <option key={emp.id} value={emp.id}>{emp.full_name}</option>
                ))}
              </Select>
            </div>
            <div className="space-y-1">
              <Label>{t('adjustments.year')}</Label>
              <Input type="number" className="w-24" value={form.period_year} onChange={(e) => setForm({ ...form, period_year: Number(e.target.value) })} />
            </div>
            <div className="space-y-1">
              <Label>{t('adjustments.month')}</Label>
              <Input type="number" min={1} max={12} className="w-20" value={form.period_month} onChange={(e) => setForm({ ...form, period_month: Number(e.target.value) })} />
            </div>
            <div className="space-y-1">
              <Label>{t('adjustments.kind')}</Label>
              <Select className="sm:w-auto" value={form.kind} onChange={(e) => setForm({ ...form, kind: e.target.value as 'earning' | 'deduction' })}>
                <option value="earning">{t('adjustments.earning')}</option>
                <option value="deduction">{t('adjustments.deduction')}</option>
              </Select>
            </div>
            <div className="space-y-1">
              <Label>{t('adjustments.amount')}</Label>
              <Input type="number" className="w-36" value={form.amount || ''} onChange={(e) => setForm({ ...form, amount: Number(e.target.value) })} />
            </div>
            <div className="space-y-1">
              <Label>{t('adjustments.reason')}</Label>
              <Input className="w-52" value={form.reason} onChange={(e) => setForm({ ...form, reason: e.target.value })} />
            </div>
            <label className="flex items-center gap-1 text-sm">
              <input type="checkbox" checked={form.taxable} onChange={(e) => setForm({ ...form, taxable: e.target.checked })} />
              {t('adjustments.taxable')}
            </label>
            <Button type="submit" disabled={create.isPending}>
              {t('adjustments.submit')}
            </Button>
            {create.isError && <span className="text-destructive text-sm">{t('adjustments.error')}</span>}
          </form>
        </CardContent>
      </Card>

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('adjustments.employee')}</TableHead>
              <TableHead>{t('adjustments.period')}</TableHead>
              <TableHead>{t('adjustments.kind')}</TableHead>
              <TableHead className="text-right">{t('adjustments.amount')}</TableHead>
              <TableHead>{t('adjustments.reason')}</TableHead>
              <TableHead>{t('payroll.status')}</TableHead>
              <TableHead className="text-right">{t('payroll.actions')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {adjustments.length === 0 ? (
              <TableRow>
                <TableCell colSpan={7} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              adjustments.map((a) => (
                <TableRow key={a.id}>
                  <TableCell className="font-medium">{a.employee?.full_name ?? a.employee_id}</TableCell>
                  <TableCell>
                    {a.period_month}/{a.period_year}
                  </TableCell>
                  <TableCell>{t(`adjustments.${a.kind}`)}</TableCell>
                  <TableCell className="text-right">{rupiah(a.amount)}</TableCell>
                  <TableCell>{a.reason}</TableCell>
                  <TableCell>
                    <Badge variant={STATUS_VARIANT[a.status] ?? 'neutral'}>{a.status}</Badge>
                  </TableCell>
                  <TableCell className="text-right">
                    {a.status === 'pending' && (
                      <Button size="sm" variant="outline" disabled={voidAdj.isPending} onClick={() => voidAdj.mutate(a.id)}>
                        {t('adjustments.void')}
                      </Button>
                    )}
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
