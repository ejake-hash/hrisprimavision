import type * as React from 'react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import {
  useActReimbursement,
  useCreateReimbursement,
  useReimbursementCategories,
  useReimbursements,
} from './api'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { useCan } from '@/lib/can'

const rupiah = (v: string | number) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v)))

const STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  pending: 'warning',
  approved: 'success',
  rejected: 'destructive',
  paid: 'success',
}

export function ReimbursementPage() {
  const { t } = useTranslation()
  const { data: categories = [] } = useReimbursementCategories()
  const { data: claims = [] } = useReimbursements()
  const create = useCreateReimbursement()
  const act = useActReimbursement()

  const canApprove = useCan('reimbursement.approve')
  const canPay = useCan('reimbursement.pay')
  const canRequest = useCan('reimbursement.request') || canApprove

  const [form, setForm] = useState({ reimbursement_category_id: 0, expense_date: '', amount: 0, description: '' })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('reimbursement.title')}</h1>

      {canRequest && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('reimbursement.new')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault()
                if (!form.reimbursement_category_id || !form.expense_date || !form.amount) return
                create.mutate(form, { onSuccess: () => setForm({ ...form, amount: 0, description: '' }) })
              }}
            >
              <div className="space-y-1">
                <Label htmlFor="cat">{t('reimbursement.category')}</Label>
                <Select
                  id="cat"
                  className="sm:w-auto"
                  value={form.reimbursement_category_id}
                  onChange={(e) => setForm({ ...form, reimbursement_category_id: Number(e.target.value) })}
                >
                  <option value={0}>—</option>
                  {categories.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.name}
                    </option>
                  ))}
                </Select>
              </div>
              <div className="space-y-1">
                <Label htmlFor="date">{t('reimbursement.date')}</Label>
                <Input id="date" type="date" value={form.expense_date} onChange={(e) => setForm({ ...form, expense_date: e.target.value })} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="amount">{t('reimbursement.amount')}</Label>
                <Input id="amount" type="number" className="w-full sm:w-40" value={form.amount || ''} onChange={(e) => setForm({ ...form, amount: Number(e.target.value) })} />
              </div>
              <div className="space-y-1">
                <Label htmlFor="desc">{t('reimbursement.description')}</Label>
                <Input id="desc" className="w-full sm:w-56" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
              </div>
              <Button type="submit" disabled={create.isPending}>
                {t('reimbursement.submit')}
              </Button>
              {create.isError && <span className="text-destructive text-sm">{t('reimbursement.error')}</span>}
            </form>
          </CardContent>
        </Card>
      )}

      <div className="rounded-md border overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>{t('reimbursement.date')}</TableHead>
              <TableHead>{t('reimbursement.category')}</TableHead>
              <TableHead className="text-right">{t('reimbursement.amount')}</TableHead>
              <TableHead>{t('payroll.status')}</TableHead>
              <TableHead className="text-right">{t('payroll.actions')}</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {claims.length === 0 ? (
              <TableRow>
                <TableCell colSpan={5} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              claims.map((r) => (
                <TableRow key={r.id}>
                  <TableCell className="font-medium">{r.expense_date}</TableCell>
                  <TableCell>{r.category?.name ?? r.reimbursement_category_id}</TableCell>
                  <TableCell className="text-right">{rupiah(r.amount)}</TableCell>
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
                      {canPay && r.status === 'approved' && !r.pay_via_payroll && (
                        <Button size="sm" disabled={act.isPending} onClick={() => act.mutate({ id: r.id, action: 'pay' })}>
                          {t('reimbursement.pay')}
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
