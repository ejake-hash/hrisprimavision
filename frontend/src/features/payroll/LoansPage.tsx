import type * as React from 'react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useApproveLoan, useCreateLoan, useLoans } from './loans-api'
import { useEmployees } from '@/features/employees/api'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Button } from '@/components/ui/button'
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

const rupiah = (v: string | number) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v)))

const STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  pending: 'warning',
  active: 'success',
  settled: 'success',
  rejected: 'destructive',
}

export function LoansPage() {
  const { t } = useTranslation()
  const now = new Date()
  const { data } = useLoans()
  const { data: employeesPage } = useEmployees(null)
  const createLoan = useCreateLoan()
  const approveLoan = useApproveLoan()
  const canApprove = useCan('loan.approve')
  const canRequest = useCan('loan.request') || canApprove

  const employees = employeesPage?.data ?? []
  const loans = data?.data ?? []

  const [form, setForm] = useState({
    employee_id: 0,
    principal: 0,
    tenor_months: 6,
    start_year: now.getFullYear(),
    start_month: now.getMonth() + 1,
    reference: '',
  })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('loans.title')}</h1>

      {canRequest && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('loans.new')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault()
                if (!form.employee_id || !form.principal) return
                createLoan.mutate(form, { onSuccess: () => setForm({ ...form, principal: 0, reference: '' }) })
              }}
            >
              <div className="space-y-1">
                <Label htmlFor="emp">{t('loans.employee')}</Label>
                <Select
                  id="emp"
                  className="w-full sm:w-56"
                  value={form.employee_id}
                  onChange={(e) => setForm({ ...form, employee_id: Number(e.target.value) })}
                >
                  <option value={0}>—</option>
                  {employees.map((emp) => (
                    <option key={emp.id} value={emp.id}>
                      {emp.employee_number} — {emp.full_name}
                    </option>
                  ))}
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="principal">{t('loans.principal')}</Label>
                <Input
                  id="principal"
                  type="number"
                  className="w-40"
                  value={form.principal || ''}
                  onChange={(e) => setForm({ ...form, principal: Number(e.target.value) })}
                />
              </div>
              <div className="space-y-1">
                <Label htmlFor="tenor">{t('loans.tenor')}</Label>
                <Input
                  id="tenor"
                  type="number"
                  className="w-24"
                  value={form.tenor_months}
                  onChange={(e) => setForm({ ...form, tenor_months: Number(e.target.value) })}
                />
              </div>
              <div className="space-y-1">
                <Label htmlFor="smonth">{t('loans.start')}</Label>
                <Select
                  id="smonth"
                  className="sm:w-auto"
                  value={form.start_month}
                  onChange={(e) => setForm({ ...form, start_month: Number(e.target.value) })}
                >
                  {MONTHS.map((m, i) => (
                    <option key={m} value={i + 1}>
                      {m}
                    </option>
                  ))}
                </Select>
              </div>
              <Button type="submit" disabled={createLoan.isPending}>
                {t('loans.submit')}
              </Button>
            </form>
          </CardContent>
        </Card>
      )}

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('loans.employee')}</TableHead>
              <TableHead className="text-right">{t('loans.principal')}</TableHead>
              <TableHead className="text-right">{t('loans.installment')}</TableHead>
              <TableHead className="text-right">{t('loans.remaining')}</TableHead>
              <TableHead>{t('payroll.status')}</TableHead>
              <TableHead className="text-right">{t('payroll.actions')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {loans.length === 0 ? (
              <TableRow>
                <TableCell colSpan={6} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              loans.map((loan) => (
                <TableRow key={loan.id}>
                  <TableCell className="font-medium">{loan.employee?.full_name ?? loan.employee_id}</TableCell>
                  <TableCell className="text-right">{rupiah(loan.principal)}</TableCell>
                  <TableCell className="text-right">{rupiah(loan.installment_amount)}</TableCell>
                  <TableCell className="text-right">{rupiah(loan.remaining_balance)}</TableCell>
                  <TableCell>
                    <Badge variant={STATUS_VARIANT[loan.status] ?? 'neutral'}>{loan.status}</Badge>
                  </TableCell>
                  <TableCell className="text-right">
                    {canApprove && loan.status === 'pending' && (
                      <Button size="sm" disabled={approveLoan.isPending} onClick={() => approveLoan.mutate(loan.id)}>
                        {t('loans.approve')}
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
