import type * as React from 'react'
import { useTranslation } from 'react-i18next'
import { useActOnInboxItem, useApprovalInbox, type InboxItem } from './api'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'

const MODULE_VARIANT: Record<InboxItem['module'], React.ComponentProps<typeof Badge>['variant']> = {
  leave: 'info',
  overtime: 'default',
  reimbursement: 'success',
  roster: 'warning',
}

export function ApprovalsInboxPage() {
  const { t } = useTranslation()
  const { data: items = [] } = useApprovalInbox()
  const act = useActOnInboxItem()

  return (
    <div className="space-y-6">
      <div className="flex items-center gap-3">
        <h1 className="text-2xl font-bold tracking-tight">{t('ess.inbox_title')}</h1>
        <span className="bg-muted rounded-full px-2.5 py-0.5 text-sm font-medium">{items.length}</span>
      </div>

      {items.length === 0 ? (
        <Card>
          <CardContent className="text-muted-foreground py-12 text-center text-sm">{t('ess.inbox_empty')}</CardContent>
        </Card>
      ) : (
        <div className="space-y-3">
          {items.map((item) => (
            <Card key={`${item.module}-${item.id}`}>
              <CardContent className="flex flex-wrap items-center justify-between gap-3 py-4">
                <div className="space-y-1">
                  <div className="flex items-center gap-2">
                    <Badge variant={MODULE_VARIANT[item.module] ?? 'neutral'}>
                      {t(`ess.module_${item.module}`)}
                    </Badge>
                    <span className="font-medium">{item.employee?.full_name ?? '—'}</span>
                    <span className="text-muted-foreground text-xs">{item.employee?.employee_number}</span>
                  </div>
                  <p className="text-sm">{item.summary}</p>
                </div>
                <div className="flex gap-2">
                  <Button size="sm" disabled={act.isPending} onClick={() => act.mutate({ item, decision: 'approve' })}>
                    {t('ess.approve')}
                  </Button>
                  <Button size="sm" variant="outline" disabled={act.isPending} onClick={() => act.mutate({ item, decision: 'reject' })}>
                    {t('ess.reject')}
                  </Button>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      )}
    </div>
  )
}
