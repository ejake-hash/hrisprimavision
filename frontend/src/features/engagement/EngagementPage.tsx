import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useAnnouncements, useCreateAnnouncement, useSignDocument, useSignatures } from './api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useCan } from '@/lib/can'
import { Badge } from '@/components/ui/badge'

const STATUS_VARIANT: Record<string, 'success' | 'warning' | 'destructive'> = {
  pending: 'warning',
  signed: 'success',
  declined: 'destructive',
}

export function EngagementPage() {
  const { t } = useTranslation()
  const { data: announcements = [] } = useAnnouncements()
  const { data: signatures = [] } = useSignatures()
  const createAnnouncement = useCreateAnnouncement()
  const sign = useSignDocument()
  const canManage = useCan('engagement.manage')

  const [form, setForm] = useState({ title: '', body: '' })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('engagement.title')}</h1>

      <div className="grid gap-4 lg:grid-cols-2">
        <div className="space-y-3">
          <h2 className="font-semibold">{t('engagement.announcements')}</h2>
          {canManage && (
            <Card>
              <CardHeader>
                <CardTitle className="text-base">{t('engagement.new_announcement')}</CardTitle>
              </CardHeader>
              <CardContent>
                <form
                  className="space-y-2"
                  onSubmit={(e) => {
                    e.preventDefault()
                    if (!form.title.trim() || !form.body.trim()) return
                    createAnnouncement.mutate(form, { onSuccess: () => setForm({ title: '', body: '' }) })
                  }}
                >
                  <div className="space-y-1">
                    <Label>{t('engagement.title_field')}</Label>
                    <Input value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
                  </div>
                  <div className="space-y-1">
                    <Label>{t('engagement.body')}</Label>
                    <textarea
                      className="border-input min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                      value={form.body}
                      onChange={(e) => setForm({ ...form, body: e.target.value })}
                    />
                  </div>
                  <Button type="submit" disabled={createAnnouncement.isPending}>
                    {t('engagement.publish')}
                  </Button>
                </form>
              </CardContent>
            </Card>
          )}
          {announcements.length === 0 ? (
            <p className="text-muted-foreground text-sm">{t('common.empty')}</p>
          ) : (
            announcements.map((a) => (
              <Card key={a.id}>
                <CardHeader className="pb-2">
                  <CardTitle className="text-base">{a.title}</CardTitle>
                </CardHeader>
                <CardContent>
                  <p className="whitespace-pre-line text-sm">{a.body}</p>
                  <p className="text-muted-foreground mt-2 text-xs">
                    {a.published_at ? new Date(a.published_at).toLocaleDateString('id-ID') : t('engagement.draft')}
                  </p>
                </CardContent>
              </Card>
            ))
          )}
        </div>

        <div className="space-y-3">
          <h2 className="font-semibold">{t('engagement.signatures')}</h2>
          {signatures.length === 0 ? (
            <p className="text-muted-foreground text-sm">{t('common.empty')}</p>
          ) : (
            signatures.map((s) => (
              <Card key={s.id}>
                <CardContent className="flex items-center justify-between py-4">
                  <div>
                    <p className="font-medium">{s.title}</p>
                    {canManage && <p className="text-muted-foreground text-xs">{s.employee?.full_name}</p>}
                    {s.signed_at && <p className="text-muted-foreground text-xs">✍ {s.signer_name}</p>}
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge variant={STATUS_VARIANT[s.status] ?? 'neutral'}>{t(`engagement.status_${s.status}`)}</Badge>
                    {s.status === 'pending' && (
                      <Button
                        size="sm"
                        disabled={sign.isPending}
                        onClick={() => {
                          const name = window.prompt(t('engagement.sign_prompt'))
                          if (name) sign.mutate({ id: s.id, signer_name: name })
                        }}
                      >
                        {t('engagement.sign')}
                      </Button>
                    )}
                  </div>
                </CardContent>
              </Card>
            ))
          )}
        </div>
      </div>
    </div>
  )
}
