import type * as React from 'react'
import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useActProfileChange, useMyProfilePhoto, useProfileChanges, useSubmitProfileChange, useUploadMyPhoto } from './api'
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

const EMPTY_FORM = {
  phone: '', email: '', address: '', almamater: '', instagram: '', tiktok: '',
}

/** Social/almamater fields rendered as a second row of the self-service form. */
const SOCIAL_FIELDS = ['almamater', 'instagram', 'tiktok'] as const

const initials = (name: string) =>
  name.split(' ').slice(0, 2).map((w) => w[0]).join('').toUpperCase()

/** Self-service profile photo — uploaded directly (no HR approval). */
function ProfilePhotoCard() {
  const { t } = useTranslation()
  const { data } = useMyProfilePhoto()
  const upload = useUploadMyPhoto()
  const [file, setFile] = useState<File | null>(null)
  const [preview, setPreview] = useState<string | null>(null)

  useEffect(() => {
    if (!file) return setPreview(null)
    const url = URL.createObjectURL(file)
    setPreview(url)
    return () => URL.revokeObjectURL(url)
  }, [file])

  const shown = preview ?? data?.photo_url ?? null

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">{t('selfservice.photo_title')}</CardTitle>
      </CardHeader>
      <CardContent className="flex flex-wrap items-center gap-4">
        <div className="bg-primary/10 text-primary flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full text-xl font-semibold">
          {shown ? <img src={shown} alt="" className="h-full w-full object-cover" /> : initials(data?.full_name ?? '')}
        </div>
        <div className="space-y-2">
          <Input type="file" accept="image/*" className="max-w-xs cursor-pointer" onChange={(e) => setFile(e.target.files?.[0] ?? null)} />
          <div className="flex items-center gap-2">
            <Button type="button" disabled={!file || upload.isPending} onClick={() => file && upload.mutate(file, { onSuccess: () => setFile(null) })}>
              {t('selfservice.photo_upload')}
            </Button>
            {upload.isSuccess && !file && <span className="text-muted-foreground text-xs">{t('selfservice.photo_done')}</span>}
            {upload.isError && <span className="text-destructive text-xs">{t('selfservice.error')}</span>}
          </div>
          <p className="text-muted-foreground text-xs">{t('selfservice.photo_hint')}</p>
        </div>
      </CardContent>
    </Card>
  )
}

export function SelfServicePage() {
  const { t } = useTranslation()
  const { data: changes = [] } = useProfileChanges()
  const submit = useSubmitProfileChange()
  const act = useActProfileChange()
  const canApprove = useCan('employee.update')

  const [form, setForm] = useState({ ...EMPTY_FORM })

  const onSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    const payload = Object.fromEntries(Object.entries(form).filter(([, v]) => v.trim() !== ''))
    if (Object.keys(payload).length === 0) return
    submit.mutate(payload, { onSuccess: () => setForm({ ...EMPTY_FORM }) })
  }

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('selfservice.title')}</h1>

      <ProfilePhotoCard />

      <Card>
        <CardHeader>
          <CardTitle className="text-base">{t('selfservice.new')}</CardTitle>
        </CardHeader>
        <CardContent>
          <p className="text-muted-foreground mb-3 text-sm">{t('selfservice.hint')}</p>
          <form className="flex flex-wrap items-end gap-3" onSubmit={onSubmit}>
            <div className="space-y-1">
              <Label htmlFor="phone">{t('selfservice.phone')}</Label>
              <Input id="phone" className="w-full sm:w-44" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
            </div>
            <div className="space-y-1">
              <Label htmlFor="email">{t('selfservice.email')}</Label>
              <Input id="email" type="email" className="w-full sm:w-56" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            </div>
            <div className="space-y-1">
              <Label htmlFor="address">{t('selfservice.address')}</Label>
              <Input id="address" className="w-full sm:w-72" value={form.address} onChange={(e) => setForm({ ...form, address: e.target.value })} />
            </div>
            {SOCIAL_FIELDS.map((k) => (
              <div key={k} className="space-y-1">
                <Label htmlFor={`ss-${k}`}>{t(`selfservice.${k}`)}</Label>
                <Input id={`ss-${k}`} className="w-full sm:w-48" value={form[k]} onChange={(e) => setForm({ ...form, [k]: e.target.value })} />
              </div>
            ))}
            <Button type="submit" disabled={submit.isPending}>
              {t('selfservice.submit')}
            </Button>
            {submit.isError && <span className="text-destructive text-sm">{t('selfservice.error')}</span>}
          </form>
        </CardContent>
      </Card>

      <div className="rounded-md border overflow-x-auto">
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
