import type * as React from 'react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useActProfileChange, useProfileChanges, useSubmitProfileChange } from './api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useCan } from '@/lib/can'

const STATUS_VARIANT: Record<string, React.ComponentProps<typeof Badge>['variant']> = {
  pending: 'warning',
  approved: 'success',
  rejected: 'destructive',
}

export function SelfServicePage() {
  const { t } = useTranslation()
  const { data: changes = [] } = useProfileChanges()
  const submit = useSubmitProfileChange()
  const act = useActProfileChange()
  const canApprove = useCan('employee.update')

  const [form, setForm] = useState({ phone: '', email: '', address: '' })

  const onSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    const payload = Object.fromEntries(Object.entries(form).filter(([, v]) => v.trim() !== ''))
    if (Object.keys(payload).length === 0) return
    submit.mutate(payload, { onSuccess: () => setForm({ phone: '', email: '', address: '' }) })
  }

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('selfservice.title')}</h1>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">{t('selfservice.new')}</CardTitle>
        </CardHeader>
        <CardContent>
          <p className="text-muted-foreground mb-3 text-sm">{t('selfservice.hint')}</p>
          <form className="flex flex-wrap items-end gap-3" onSubmit={onSubmit}>
            <div className="space-y-1">
              <Label htmlFor="phone">{t('selfservice.phone')}</Label>
              <Input id="phone" className="w-44" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
            </div>
            <div className="space-y-1">
              <Label htmlFor="email">{t('selfservice.email')}</Label>
              <Input id="email" type="email" className="w-56" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            </div>
            <div className="space-y-1">
              <Label htmlFor="address">{t('selfservice.address')}</Label>
              <Input id="address" className="w-72" value={form.address} onChange={(e) => setForm({ ...form, address: e.target.value })} />
            </div>
            <Button type="submit" disabled={submit.isPending}>
              {t('selfservice.submit')}
            </Button>
            {submit.isError && <span className="text-destructive text-sm">{t('selfservice.error')}</span>}
          </form>
        </CardContent>
      </Card>

      <div className="rounded-md border">
        <Table>
          <TableHeader>
            <TableRow>
              {canApprove && <TableHead>{t('selfservice.employee')}</TableHead>}
              <TableHead>{t('selfservice.changes')}</TableHead>
              <TableHead>{t('selfservice.status')}</TableHead>
              {canApprove && <TableHead className="text-right">{t('selfservice.actions')}</TableHead>}
            </TableRow>
          </TableHeader>
          <TableBody>
            {changes.length === 0 ? (
              <TableRow>
                <TableCell colSpan={canApprove ? 4 : 2} className="text-muted-foreground">
                  {t('common.empty')}
                </TableCell>
              </TableRow>
            ) : (
              changes.map((c) => (
                <TableRow key={c.id}>
                  {canApprove && <TableCell className="font-medium">{c.employee?.full_name ?? c.employee_id}</TableCell>}
                  <TableCell className="text-sm">
                    {Object.entries(c.changes).map(([k, v]) => (
                      <div key={k}>
                        <span className="text-muted-foreground">{t(`selfservice.${k}`, k)}:</span> {v}
                      </div>
                    ))}
                  </TableCell>
                  <TableCell>
                    <Badge variant={STATUS_VARIANT[c.status] ?? 'neutral'}>{c.status}</Badge>
                  </TableCell>
                  {canApprove && (
                    <TableCell className="text-right">
                      {c.status === 'pending' && (
                        <div className="flex justify-end gap-2">
                          <Button size="sm" disabled={act.isPending} onClick={() => act.mutate({ id: c.id, action: 'approve' })}>
                            {t('ess.approve')}
                          </Button>
                          <Button size="sm" variant="outline" disabled={act.isPending} onClick={() => act.mutate({ id: c.id, action: 'reject' })}>
                            {t('ess.reject')}
                          </Button>
                        </div>
                      )}
                    </TableCell>
                  )}
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>
    </div>
  )
}
